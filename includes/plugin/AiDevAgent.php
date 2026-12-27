<?php

if (!defined('IN_APP')) {
    http_response_code(403);
    exit;
}

/**
 * 管理后台 AI 开发：OpenAI 兼容 chat + 沙箱文件工具（仅 plugins/ 可写）
 */
class AiDevAgent
{
    const MAX_LOOPS = 12;
    const MAX_READ = 80000;
    const MAX_WRITE = 200000;
    const MAX_GREP = 80;
    const MAX_TOOL_OUT = 24000;

    public static function skillsDir()
    {
        return rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/includes/plugin/ai_skills';
    }

    public static function pluginsDir()
    {
        return rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/plugins';
    }

    public static function docsDir()
    {
        return rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/docs';
    }

    public static function ensureKeys()
    {
        global $DB, $conf;
        $defaults = [
            'ai_api_url' => 'https://api.openai.com/v1',
            'ai_api_key' => '',
            'ai_api_model' => 'gpt-4o-mini',
            'ai_api_provider' => 'openai',
            'ai_api_vision' => '0',
            'ai_api_ctx_rounds' => '20',
            'ai_api_max_tokens' => '4096',
            'ai_api_thinking' => '0',
            'ai_api_models' => '[]',
        ];
        foreach ($defaults as $k => $v) {
            if (!isset($conf[$k])) {
                $conf[$k] = $v;
            }
            if ($DB && !$DB->has('config', ['K' => $k])) {
                $DB->insert('config', ['K' => $k, 'V' => (string) $v]);
            }
        }
    }

    public static function getPublicConfig()
    {
        global $conf;
        self::ensureKeys();
        return [
            'api_url' => (string) ((isset($conf['ai_api_url']) ? $conf['ai_api_url'] : '')),
            'model' => (string) ((isset($conf['ai_api_model']) ? $conf['ai_api_model'] : 'gpt-4o-mini')),
            'provider' => (string) ((isset($conf['ai_api_provider']) ? $conf['ai_api_provider'] : 'openai')),
            'vision' => ((int) ((isset($conf['ai_api_vision']) ? $conf['ai_api_vision'] : 0)) === 1),
            'ctx_rounds' => (int) ((isset($conf['ai_api_ctx_rounds']) ? $conf['ai_api_ctx_rounds'] : 20)),
            'max_tokens' => (int) ((isset($conf['ai_api_max_tokens']) ? $conf['ai_api_max_tokens'] : 4096)),
            'thinking' => ((int) ((isset($conf['ai_api_thinking']) ? $conf['ai_api_thinking'] : 0)) === 1),
            'has_key' => !empty($conf['ai_api_key']),
            'models' => self::savedModels(),
            'providers' => self::providers(),
        ];
    }

    public static function saveConfig($data)
    {
        global $conf;
        self::ensureKeys();
        if (isset($data['api_url'])) {
            self::upsertConf('ai_api_url', trim((string) $data['api_url']));
        }
        if (isset($data['model'])) {
            self::upsertConf('ai_api_model', trim((string) $data['model']));
        }
        if (isset($data['provider'])) {
            self::upsertConf('ai_api_provider', trim((string) $data['provider']));
        }
        if (isset($data['vision'])) {
            $on = $data['vision'] === true || $data['vision'] === 1 || $data['vision'] === '1';
            self::upsertConf('ai_api_vision', $on ? '1' : '0');
        }
        if (isset($data['ctx_rounds'])) {
            $n = (int) $data['ctx_rounds'];
            if ($n < 1) {
                $n = 1;
            }
            if ($n > 80) {
                $n = 80;
            }
            self::upsertConf('ai_api_ctx_rounds', (string) $n);
        }
        if (isset($data['thinking'])) {
            $on = $data['thinking'] === true || $data['thinking'] === 1 || $data['thinking'] === '1';
            self::upsertConf('ai_api_thinking', $on ? '1' : '0');
        }
        if (isset($data['max_tokens'])) {
            $n = (int) $data['max_tokens'];
            if ($n < 256) {
                $n = 256;
            }
            if ($n > 128000) {
                $n = 128000;
            }
            self::upsertConf('ai_api_max_tokens', (string) $n);
        }
        if (array_key_exists('api_key', $data) && (string) $data['api_key'] !== '') {
            self::upsertConf('ai_api_key', trim((string) $data['api_key']));
        }
        if (isset($data['models']) && is_array($data['models'])) {
            self::storeModels($data['models']);
        }
        return ['code' => 1, 'msg' => '已保存', 'data' => self::getPublicConfig()];
    }

    public static function savedModels()
    {
        global $conf;
        $raw = (string) ((isset($conf['ai_api_models']) ? $conf['ai_api_models'] : '[]'));
        $arr = json_decode($raw, true);
        if (!is_array($arr)) {
            return [];
        }
        $out = [];
        foreach ($arr as $id) {
            $id = trim((string) $id);
            if ($id !== '' && !in_array($id, $out, true)) {
                $out[] = $id;
            }
        }
        return $out;
    }

    public static function storeModels($list)
    {
        $out = [];
        if (!is_array($list)) {
            return;
        }
        foreach ($list as $id) {
            $id = trim((string) $id);
            if ($id !== '' && !in_array($id, $out, true)) {
                $out[] = $id;
            }
        }
        self::upsertConf('ai_api_models', json_encode($out, JSON_UNESCAPED_UNICODE));
    }

    public static function providers()
    {
        return [
            ['id' => 'openai', 'name' => 'OpenAI', 'url' => 'https://api.openai.com/v1'],
            ['id' => 'deepseek', 'name' => 'DeepSeek', 'url' => 'https://api.deepseek.com'],
            ['id' => 'zhipu', 'name' => '智谱 GLM', 'url' => 'https://open.bigmodel.cn/api/paas/v4'],
            ['id' => 'qwen', 'name' => '通义千问', 'url' => 'https://dashscope.aliyuncs.com/compatible-mode/v1'],
            ['id' => 'moonshot', 'name' => '月之暗面 Kimi', 'url' => 'https://api.moonshot.cn/v1'],
            ['id' => 'siliconflow', 'name' => '硅基流动', 'url' => 'https://api.siliconflow.cn/v1'],
            ['id' => 'volcengine', 'name' => '火山方舟', 'url' => 'https://ark.cn-beijing.volces.com/api/v3'],
            ['id' => 'openrouter', 'name' => 'OpenRouter', 'url' => 'https://openrouter.ai/api/v1'],
            ['id' => 'groq', 'name' => 'Groq', 'url' => 'https://api.groq.com/openai/v1'],
            ['id' => 'gemini', 'name' => 'Google Gemini', 'url' => 'https://generativelanguage.googleapis.com/v1beta/openai'],
            ['id' => 'minimax', 'name' => 'MiniMax', 'url' => 'https://api.minimax.chat/v1'],
            ['id' => 'ollama', 'name' => 'Ollama 本地', 'url' => 'http://127.0.0.1:11434/v1'],
            ['id' => 'custom', 'name' => '自定义兼容接口', 'url' => ''],
        ];
    }

    public static function listModels($data)
    {
        global $conf;
        self::ensureKeys();
        $url = '';
        $key = '';
        if (is_array($data)) {
            $url = trim((string) ((isset($data['api_url']) ? $data['api_url'] : '')));
            $key = trim((string) ((isset($data['api_key']) ? $data['api_key'] : '')));
        }
        if ($url === '') {
            $url = (string) ((isset($conf['ai_api_url']) ? $conf['ai_api_url'] : ''));
        }
        if ($key === '') {
            $key = (string) ((isset($conf['ai_api_key']) ? $conf['ai_api_key'] : ''));
        }
        if ($url === '' || $key === '') {
            return ['code' => -1, 'msg' => '请先填写接口地址和密钥'];
        }
        $murl = self::normalizeModelsUrl($url);
        $resp = self::httpGetJson($murl, $key);
        if ((int) $resp['code'] !== 1) {
            return $resp;
        }
        $json = $resp['data'];
        $list = self::extractModelIds($json);
        if (count($list) > 500) {
            $list = array_slice($list, 0, 500);
        }
        if ($list) {
            self::storeModels($list);
        }
        return ['code' => 1, 'data' => ['models' => $list, 'endpoint' => $murl]];
    }

    public static function listSkills()
    {
        $dir = self::skillsDir();
        $out = [];
        if (!is_dir($dir)) {
            return $out;
        }
        foreach (scandir($dir) as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            if (!preg_match('/\.(md|txt)$/i', $f)) {
                continue;
            }
            $out[] = [
                'id' => $f,
                'path' => 'skills/' . $f,
            ];
        }
        return $out;
    }

    /**
     * @param array $userMessages [{role,content}]
     * @param string $mode plugin|template
     * @param array $opts model / thinking
     * @return array
     */
    public static function chat($userMessages, $mode = 'plugin', $opts = [])
    {
        $ctx = self::buildChatContext($userMessages, $mode, $opts);
        if ((int) $ctx['code'] !== 1) {
            return $ctx;
        }
        $url = $ctx['url'];
        $key = $ctx['key'];
        $model = $ctx['model'];
        $provider = $ctx['provider'];
        $thinking = $ctx['thinking'];
        $messages = $ctx['messages'];
        $maxTokens = $ctx['max_tokens'];
        $tools = self::toolDefs();

        $traces = [];
        $changed = [];
        $final = '';
        $reasoning = '';

        for ($i = 0; $i < self::MAX_LOOPS; $i++) {
            $payload = [
                'model' => $model,
                'messages' => $messages,
                'tools' => $tools,
                'tool_choice' => 'auto',
                'temperature' => 0.2,
                'max_tokens' => $maxTokens,
            ];
            self::applyThinking($payload, $thinking, $provider);
            $resp = self::httpJson($url, $key, $payload);
            if ((int) $resp['code'] !== 1) {
                return $resp;
            }
            $choice = $resp['data'];
            $msg = (isset($choice['message']) && is_array($choice['message'])) ? $choice['message'] : [];
            $toolCalls = [];
            if (!empty($msg['tool_calls']) && is_array($msg['tool_calls'])) {
                $toolCalls = $msg['tool_calls'];
            } elseif (!empty($msg['function_call']) && is_array($msg['function_call'])) {
                $toolCalls = [[
                    'id' => 'call_legacy',
                    'type' => 'function',
                    'function' => $msg['function_call'],
                ]];
            }

            if (empty($toolCalls)) {
                $final = (string) ((isset($msg['content']) ? $msg['content'] : ''));
                if (!empty($msg['reasoning_content'])) {
                    $reasoning = (string) $msg['reasoning_content'];
                } elseif (!empty($msg['reasoning'])) {
                    $reasoning = is_string($msg['reasoning']) ? $msg['reasoning'] : '';
                }
                break;
            }

            $assistantMsg = [
                'role' => 'assistant',
                'content' => isset($msg['content']) ? $msg['content'] : null,
                'tool_calls' => $toolCalls,
            ];
            $messages[] = $assistantMsg;

            foreach ($toolCalls as $tc) {
                $fn = (isset($tc['function']) && is_array($tc['function'])) ? $tc['function'] : [];
                $name = (string) ((isset($fn['name']) ? $fn['name'] : ''));
                $rawArgs = (isset($fn['arguments']) ? $fn['arguments'] : '{}');
                $args = is_array($rawArgs) ? $rawArgs : json_decode((string) $rawArgs, true);
                if (!is_array($args)) {
                    $args = [];
                }
                $exec = self::execTool($name, $args);
                if (!empty($exec['files']) && is_array($exec['files'])) {
                    foreach ($exec['files'] as $fp) {
                        $changed[$fp] = true;
                    }
                }
                $out = (string) ((isset($exec['output']) ? $exec['output'] : ''));
                $traces[] = [
                    'name' => $name,
                    'args' => $args,
                    'ok' => !empty($exec['ok']),
                    'preview' => mb_substr($out, 0, 400),
                ];
                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => (string) ((isset($tc['id']) ? $tc['id'] : 'call')),
                    'content' => mb_substr($out, 0, self::MAX_TOOL_OUT),
                ];
            }
        }

        if ($final === '' && !empty($traces)) {
            $final = '已执行工具，请查看下方文件变更。若未完成请继续说明需求。';
        }

        return [
            'code' => 1,
            'data' => [
                'content' => $final,
                'reasoning' => $reasoning,
                'traces' => $traces,
                'files' => array_keys($changed),
            ],
        ];
    }

    public static function chatStream($userMessages, $mode = 'plugin', $opts = [])
    {
        self::startSse();
        $ctx = self::buildChatContext($userMessages, $mode, $opts);
        if ((int) $ctx['code'] !== 1) {
            self::sse('error', ['msg' => $ctx['msg']]);
            self::sse('done', new \stdClass());
            return;
        }
        $url = $ctx['url'];
        $key = $ctx['key'];
        $model = $ctx['model'];
        $provider = $ctx['provider'];
        $thinking = $ctx['thinking'];
        $messages = $ctx['messages'];
        $maxTokens = $ctx['max_tokens'];
        $tools = self::toolDefs();
        $traces = [];
        $changed = [];
        $final = '';
        $reasoning = '';

        for ($i = 0; $i < self::MAX_LOOPS; $i++) {
            $payload = [
                'model' => $model,
                'messages' => $messages,
                'tools' => $tools,
                'tool_choice' => 'auto',
                'temperature' => 0.2,
                'max_tokens' => $maxTokens,
                'stream' => true,
            ];
            self::applyThinking($payload, $thinking, $provider);
            $resp = self::httpStream($url, $key, $payload);
            if ((int) $resp['code'] !== 1) {
                self::sse('error', ['msg' => (isset($resp['msg']) ? $resp['msg'] : '模型请求失败')]);
                self::sse('done', new \stdClass());
                return;
            }
            $msg = $resp['data'];
            $toolCalls = (isset($msg['tool_calls']) && is_array($msg['tool_calls'])) ? $msg['tool_calls'] : [];
            if (empty($toolCalls)) {
                $final = (string) ((isset($msg['content']) ? $msg['content'] : ''));
                $reasoning = (string) ((isset($msg['reasoning']) ? $msg['reasoning'] : ''));
                break;
            }
            $messages[] = [
                'role' => 'assistant',
                'content' => isset($msg['content']) ? $msg['content'] : null,
                'tool_calls' => $toolCalls,
            ];
            foreach ($toolCalls as $tc) {
                $fn = (isset($tc['function']) && is_array($tc['function'])) ? $tc['function'] : [];
                $name = (string) ((isset($fn['name']) ? $fn['name'] : ''));
                $rawArgs = (isset($fn['arguments']) ? $fn['arguments'] : '{}');
                $args = is_array($rawArgs) ? $rawArgs : json_decode((string) $rawArgs, true);
                if (!is_array($args)) {
                    $args = [];
                }
                $exec = self::execTool($name, $args);
                if (!empty($exec['files']) && is_array($exec['files'])) {
                    foreach ($exec['files'] as $fp) {
                        $changed[$fp] = true;
                    }
                }
                $out = (string) ((isset($exec['output']) ? $exec['output'] : ''));
                $trace = [
                    'name' => $name,
                    'args' => $args,
                    'ok' => !empty($exec['ok']),
                    'preview' => function_exists('mb_substr') ? mb_substr($out, 0, 400) : substr($out, 0, 400),
                ];
                $traces[] = $trace;
                self::sse('trace', $trace);
                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => (string) ((isset($tc['id']) ? $tc['id'] : 'call')),
                    'content' => function_exists('mb_substr') ? mb_substr($out, 0, self::MAX_TOOL_OUT) : substr($out, 0, self::MAX_TOOL_OUT),
                ];
            }
        }
        if ($final === '' && !empty($traces)) {
            $final = '已执行工具，请查看下方文件变更。若未完成请继续说明需求。';
            self::sse('delta', ['text' => $final]);
        }
        self::sse('done', [
            'content' => $final,
            'reasoning' => $reasoning,
            'traces' => $traces,
            'files' => array_keys($changed),
        ]);
    }

    private static function buildChatContext($userMessages, $mode, $opts)
    {
        global $conf;
        self::ensureKeys();
        @set_time_limit(180);
        if (!is_array($opts)) {
            $opts = [];
        }
        $url = self::normalizeChatUrl((string) ((isset($conf['ai_api_url']) ? $conf['ai_api_url'] : '')));
        $key = (string) ((isset($conf['ai_api_key']) ? $conf['ai_api_key'] : ''));
        $model = (string) ((isset($conf['ai_api_model']) ? $conf['ai_api_model'] : 'gpt-4o-mini'));
        if (!empty($opts['model'])) {
            $model = trim((string) $opts['model']);
        }
        $provider = (string) ((isset($conf['ai_api_provider']) ? $conf['ai_api_provider'] : 'openai'));
        $thinking = ((int) ((isset($conf['ai_api_thinking']) ? $conf['ai_api_thinking'] : 0)) === 1);
        if (array_key_exists('thinking', $opts)) {
            $thinking = $opts['thinking'] === true || $opts['thinking'] === 1 || $opts['thinking'] === '1';
        }
        $vision = ((int) ((isset($conf['ai_api_vision']) ? $conf['ai_api_vision'] : 0)) === 1);
        $rounds = (int) ((isset($conf['ai_api_ctx_rounds']) ? $conf['ai_api_ctx_rounds'] : 20));
        $maxTokens = (int) ((isset($conf['ai_api_max_tokens']) ? $conf['ai_api_max_tokens'] : 4096));
        if ($rounds < 1) {
            $rounds = 1;
        }
        if ($rounds > 80) {
            $rounds = 80;
        }
        if ($maxTokens < 256) {
            $maxTokens = 256;
        }
        if ($maxTokens > 128000) {
            $maxTokens = 128000;
        }
        if ($url === '' || $key === '') {
            return ['code' => -1, 'msg' => '请先在本页填写兼容 OpenAI 的接口地址和密钥'];
        }
        $mode = $mode === 'template' ? 'template' : 'plugin';
        $messages = [];
        $messages[] = ['role' => 'system', 'content' => self::systemPrompt($mode)];
        if (!is_array($userMessages)) {
            $userMessages = [];
        }
        $history = [];
        foreach ($userMessages as $m) {
            if (!is_array($m)) {
                continue;
            }
            $role = (string) ((isset($m['role']) ? $m['role'] : ''));
            if (!in_array($role, ['user', 'assistant'], true)) {
                continue;
            }
            $built = self::buildMessageContent($m, $vision);
            if ($built === null) {
                continue;
            }
            $history[] = ['role' => $role, 'content' => $built];
        }
        if (count($history) > $rounds * 2) {
            $history = array_slice($history, -($rounds * 2));
        }
        foreach ($history as $h) {
            $messages[] = $h;
        }
        if (count($messages) < 2) {
            return ['code' => -1, 'msg' => '请输入需求'];
        }
        return [
            'code' => 1,
            'url' => $url,
            'key' => $key,
            'model' => $model,
            'provider' => $provider,
            'thinking' => $thinking,
            'messages' => $messages,
            'max_tokens' => $maxTokens,
        ];
    }

    private static function startSse()
    {
        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        @ini_set('output_buffering', 'off');
        @ini_set('zlib.output_compression', 0);
        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');
        ignore_user_abort(true);
    }

    private static function sse($event, $data)
    {
        echo 'event: ' . $event . "\n";
        echo 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
        @flush();
    }

    private static function applyThinking(&$payload, $thinking, $provider)
    {
        if ($thinking) {
            $payload['enable_thinking'] = true;
            if (in_array($provider, ['openai', 'openrouter', 'groq', 'custom'], true)) {
                $payload['reasoning_effort'] = 'medium';
            }
            if (in_array($provider, ['zhipu', 'deepseek', 'moonshot', 'qwen', 'siliconflow', 'volcengine'], true)) {
                $payload['thinking'] = ['type' => 'enabled'];
            }
            return;
        }
        if (in_array($provider, ['deepseek', 'zhipu', 'qwen', 'siliconflow', 'volcengine', 'moonshot'], true)) {
            $payload['enable_thinking'] = false;
        }
    }

    private static function extractModelIds($json)
    {
        $ids = [];
        $push = function ($id) use (&$ids) {
            $id = trim((string) $id);
            if ($id === '' || strlen($id) > 128) {
                return;
            }
            if (isset($ids[$id])) {
                return;
            }
            $ids[$id] = true;
        };
        $fromRow = function ($row) use ($push) {
            if (is_string($row)) {
                $push($row);
                return;
            }
            if (!is_array($row)) {
                return;
            }
            foreach (['id', 'model', 'model_id', 'model_name', 'name'] as $k) {
                if (!empty($row[$k]) && is_string($row[$k])) {
                    $push($row[$k]);
                    return;
                }
            }
        };
        $buckets = [];
        if (is_array($json)) {
            foreach (['data', 'models', 'list', 'result'] as $k) {
                if (isset($json[$k]) && is_array($json[$k])) {
                    $buckets[] = $json[$k];
                }
            }
            if (isset($json['data']['data']) && is_array($json['data']['data'])) {
                $buckets[] = $json['data']['data'];
            }
            if (!$buckets) {
                $buckets[] = $json;
            }
        }
        foreach ($buckets as $rows) {
            $isList = array_keys($rows) === range(0, count($rows) - 1);
            if (!$isList) {
                foreach ($rows as $k => $v) {
                    if (is_string($k) && !is_numeric($k) && is_array($v)) {
                        $push($k);
                    }
                    $fromRow($v);
                }
            } else {
                foreach ($rows as $row) {
                    $fromRow($row);
                }
            }
        }
        $list = array_keys($ids);
        sort($list, SORT_STRING);
        return $list;
    }

    private static function upsertConf($key, $value)
    {
        global $DB, $conf, $dbconfig;
        $conf[$key] = $value;
        if ($DB->has('config', ['K' => $key])) {
            $DB->update('config', ['V' => $value], ['K' => $key]);
        } else {
            $DB->insert('config', ['K' => $key, 'V' => $value]);
        }
        if (!empty($dbconfig['redis_code']) && (int) $dbconfig['redis_code'] === 1) {
            $redis = function_exists('Redis') ? Redis() : null;
            if ($redis && !empty($dbconfig['zhuzhan'])) {
                $redis->set(md5($dbconfig['zhuzhan']), xuliehua($conf));
            }
        }
    }

    private static function buildMessageContent($m, $vision)
    {
        $content = isset($m['content']) ? $m['content'] : '';
        $text = is_string($content) ? $content : '';
        $images = [];
        if ($vision && !empty($m['images']) && is_array($m['images'])) {
            foreach ($m['images'] as $img) {
                $img = (string) $img;
                if (strpos($img, 'data:image/') !== 0) {
                    continue;
                }
                if (strlen($img) > 5 * 1024 * 1024) {
                    continue;
                }
                $images[] = $img;
            }
        }
        if ($vision && $images) {
            $parts = [];
            if ($text !== '') {
                $parts[] = ['type' => 'text', 'text' => $text];
            }
            foreach ($images as $img) {
                $parts[] = ['type' => 'image_url', 'image_url' => ['url' => $img]];
            }
            return $parts;
        }
        if ($text === '') {
            return null;
        }
        return $text;
    }

    private static function normalizeChatUrl($url)
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('/chat\/completions\/?$/', $url)) {
            return rtrim($url, '/');
        }
        return rtrim($url, '/') . '/chat/completions';
    }

    private static function normalizeModelsUrl($url)
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        $url = rtrim($url, '/');
        if (preg_match('/chat\/completions$/', $url)) {
            return preg_replace('/chat\/completions$/', 'models', $url);
        }
        if (preg_match('/\/models$/', $url)) {
            return $url;
        }
        return $url . '/models';
    }

    private static function systemPrompt($mode)
    {
        $index = self::readSkillFile('SKILL.md');
        $sec = self::readSkillFile('05-security.md');
        $extra = $mode === 'template'
            ? self::readSkillFile('04-template.md')
            : self::readSkillFile('01-structure.md') . "\n" . self::readSkillFile('02-hooks.md');
        $goal = $mode === 'template'
            ? '当前任务：开发或修改「模板插件」（category=template，含 theme/）。'
            : '当前任务：开发或修改「功能插件」（钩子扩展业务）。';
        return "你是精简网课站点的插件/模板开发助手。用中文简短回复。\n"
            . "必须用工具读示例和 skill，再写入 plugins/{id}/。不要只给代码不落盘。\n"
            . "写完 plugin.json + plugin.php 后，若用户要求安装则调用 install_plugin。\n"
            . $goal . "\n\n" . $index . "\n\n" . $extra . "\n\n" . $sec;
    }

    private static function readSkillFile($name)
    {
        $p = self::skillsDir() . '/' . $name;
        if (!is_file($p)) {
            return '';
        }
        return (string) file_get_contents($p);
    }

    private static function toolDefs()
    {
        $p = function ($props, $req) {
            return [
                'type' => 'object',
                'properties' => $props,
                'required' => $req,
            ];
        };
        $fn = function ($name, $desc, $params) {
            return [
                'type' => 'function',
                'function' => [
                    'name' => $name,
                    'description' => $desc,
                    'parameters' => $params,
                ],
            ];
        };
        return [
            $fn('load_skill', '读取一条开发 skill（文件名如 03-hooks-catalog.md）', $p([
                'name' => ['type' => 'string', 'description' => 'ai_skills 下文件名'],
            ], ['name'])),
            $fn('list_dir', '列出目录。path 相对沙箱：plugins/... 或 skills 或 docs', $p([
                'path' => ['type' => 'string'],
            ], ['path'])),
            $fn('glob_files', '按 glob 找文件，如 plugins/**/*.php', $p([
                'pattern' => ['type' => 'string'],
            ], ['pattern'])),
            $fn('grep_files', '在允许目录内正则检索代码', $p([
                'pattern' => ['type' => 'string'],
                'path' => ['type' => 'string', 'description' => '相对路径，可空表示 plugins'],
            ], ['pattern'])),
            $fn('read_file', '读取文本文件', $p([
                'path' => ['type' => 'string'],
            ], ['path'])),
            $fn('write_file', '写入/覆盖文件（仅 plugins/{id}/ 下）', $p([
                'path' => ['type' => 'string', 'description' => '如 my_plugin/plugin.php'],
                'content' => ['type' => 'string'],
            ], ['path', 'content'])),
            $fn('search_replace', '替换文件中的一段原文（仅 plugins/）', $p([
                'path' => ['type' => 'string'],
                'old_string' => ['type' => 'string'],
                'new_string' => ['type' => 'string'],
            ], ['path', 'old_string', 'new_string'])),
            $fn('install_plugin', '安装并启用已写入的本地插件', $p([
                'plugin_id' => ['type' => 'string'],
            ], ['plugin_id'])),
        ];
    }

    private static function execTool($name, $args)
    {
        try {
            switch ($name) {
                case 'load_skill':
                    return self::toolLoadSkill((string) ((isset($args['name']) ? $args['name'] : '')));
                case 'list_dir':
                    return self::toolListDir((string) ((isset($args['path']) ? $args['path'] : 'plugins')));
                case 'glob_files':
                    return self::toolGlob((string) ((isset($args['pattern']) ? $args['pattern'] : '')));
                case 'grep_files':
                    return self::toolGrep(
                        (string) ((isset($args['pattern']) ? $args['pattern'] : '')),
                        (string) ((isset($args['path']) ? $args['path'] : 'plugins'))
                    );
                case 'read_file':
                    return self::toolRead((string) ((isset($args['path']) ? $args['path'] : '')));
                case 'write_file':
                    return self::toolWrite(
                        (string) ((isset($args['path']) ? $args['path'] : '')),
                        (string) ((isset($args['content']) ? $args['content'] : ''))
                    );
                case 'search_replace':
                    return self::toolReplace(
                        (string) ((isset($args['path']) ? $args['path'] : '')),
                        (string) ((isset($args['old_string']) ? $args['old_string'] : '')),
                        (string) ((isset($args['new_string']) ? $args['new_string'] : ''))
                    );
                case 'install_plugin':
                    return self::toolInstall((string) ((isset($args['plugin_id']) ? $args['plugin_id'] : '')));
                default:
                    return ['ok' => false, 'output' => '未知工具: ' . $name];
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'output' => '工具异常: ' . $e->getMessage()];
        }
    }

    private static function toolLoadSkill($name)
    {
        $name = basename(str_replace('\\', '/', $name));
        if (!preg_match('/^[A-Za-z0-9._-]+\.(md|txt)$/', $name)) {
            return ['ok' => false, 'output' => '非法 skill 名'];
        }
        $abs = self::skillsDir() . '/' . $name;
        if (!is_file($abs)) {
            return ['ok' => false, 'output' => 'skill 不存在'];
        }
        return ['ok' => true, 'output' => (string) file_get_contents($abs)];
    }

    /**
     * 解析沙箱路径。write=true 仅允许 plugins/{合法id}/...
     * @return array{ok:bool,abs?:string,rel?:string,output?:string}
     */
    private static function resolvePath($rel, $write)
    {
        $rel = str_replace('\\', '/', trim($rel));
        $rel = ltrim($rel, '/');
        if ($rel === '' || strpos($rel, '..') !== false) {
            return ['ok' => false, 'output' => '非法路径'];
        }
        $root = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
        $plugins = self::pluginsDir();
        $skills = self::skillsDir();
        $docs = self::docsDir();

        if (strpos($rel, 'skills/') === 0 || $rel === 'skills') {
            if ($write) {
                return ['ok' => false, 'output' => 'skill 只读'];
            }
            $abs = $skills . substr($rel, strlen('skills'));
        } elseif (strpos($rel, 'docs/') === 0 || $rel === 'docs') {
            if ($write) {
                return ['ok' => false, 'output' => '文档只读'];
            }
            $abs = $docs . substr($rel, strlen('docs'));
        } else {
            if (strpos($rel, 'plugins/') === 0) {
                $rel = substr($rel, strlen('plugins/'));
            }
            if ($write) {
                $parts = explode('/', $rel);
                $id = (string) $parts[0];
                if (!preg_match('/^[a-z][a-z0-9_]*$/', $id)) {
                    return ['ok' => false, 'output' => '插件 id 须小写字母开头，仅字母数字下划线'];
                }
            }
            $abs = $plugins . '/' . $rel;
            $rel = 'plugins/' . $rel;
        }

        $realBase = [
            realpath($plugins),
            realpath($skills) ?: $skills,
            realpath($docs) ?: $docs,
        ];
        $parent = dirname($abs);
        if ($write && !is_dir($parent)) {
            // 允许尚未创建的插件目录
        } elseif (is_file($abs) || is_dir($abs)) {
            $real = realpath($abs);
            if ($real === false) {
                return ['ok' => false, 'output' => '路径无效'];
            }
            $ok = false;
            foreach ($realBase as $b) {
                if ($b && strpos($real, $b) === 0) {
                    $ok = true;
                    break;
                }
            }
            if (!$ok) {
                return ['ok' => false, 'output' => '超出沙箱'];
            }
            $abs = $real;
        }

        return ['ok' => true, 'abs' => $abs, 'rel' => $rel];
    }

    private static function toolListDir($path)
    {
        $r = self::resolvePath($path === '' ? 'plugins' : $path, false);
        if (empty($r['ok'])) {
            return $r;
        }
        $abs = $r['abs'];
        if (!is_dir($abs)) {
            return ['ok' => false, 'output' => '不是目录'];
        }
        $names = [];
        foreach (scandir($abs) as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            $names[] = (is_dir($abs . '/' . $f) ? $f . '/' : $f);
        }
        return ['ok' => true, 'output' => implode("\n", $names)];
    }

    private static function toolGlob($pattern)
    {
        $pattern = str_replace('\\', '/', $pattern);
        if ($pattern === '' || strpos($pattern, '..') !== false) {
            return ['ok' => false, 'output' => '非法 pattern'];
        }
        if (strpos($pattern, 'skills/') === 0) {
            $base = self::skillsDir();
            $rest = substr($pattern, 7);
        } elseif (strpos($pattern, 'docs/') === 0) {
            $base = self::docsDir();
            $rest = substr($pattern, 5);
        } else {
            $rest = preg_replace('#^plugins/#', '', $pattern);
            $base = self::pluginsDir();
        }
        $out = [];
        if (strpos($rest, '**') !== false) {
            if (!is_dir($base)) {
                return ['ok' => true, 'output' => '(无匹配)'];
            }
            $rx = preg_quote($rest, '#');
            $rx = str_replace('\*\*', '.*', $rx);
            $rx = str_replace('\*', '[^/]*', $rx);
            $rx = str_replace('\?', '.', $rx);
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
            $n = 0;
            foreach ($it as $f) {
                if (!$f->isFile()) {
                    continue;
                }
                $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($base))), '/');
                if (preg_match('#^' . $rx . '$#', $rel)) {
                    $out[] = self::toRel($f->getPathname());
                    $n++;
                    if ($n >= 80) {
                        break;
                    }
                }
            }
        } else {
            $hits = glob($base . '/' . $rest);
            if ($hits === false) {
                $hits = [];
            }
            foreach ($hits as $h) {
                if (count($out) >= 80) {
                    break;
                }
                $out[] = self::toRel($h);
            }
        }
        return ['ok' => true, 'output' => $out ? implode("\n", $out) : '(无匹配)'];
    }

    private static function toolGrep($pattern, $path)
    {
        if ($pattern === '') {
            return ['ok' => false, 'output' => '缺少 pattern'];
        }
        $r = self::resolvePath($path === '' ? 'plugins' : $path, false);
        if (empty($r['ok'])) {
            return $r;
        }
        $abs = $r['abs'];
        $files = [];
        if (is_file($abs)) {
            $files[] = $abs;
        } elseif (is_dir($abs)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile()) {
                    continue;
                }
                $ext = strtolower(pathinfo($f->getFilename(), PATHINFO_EXTENSION));
                if (!in_array($ext, ['php', 'json', 'md', 'sql', 'html', 'js', 'css', 'txt'], true)) {
                    continue;
                }
                $files[] = $f->getPathname();
                if (count($files) > 400) {
                    break;
                }
            }
        }
        $lines = [];
        $n = 0;
        foreach ($files as $file) {
            $txt = @file_get_contents($file);
            if ($txt === false) {
                continue;
            }
            $arr = explode("\n", $txt);
            foreach ($arr as $i => $line) {
                $ok = @preg_match('#' . str_replace('#', '\#', $pattern) . '#u', $line);
                if ($ok === 1) {
                    $lines[] = self::toRel($file) . ':' . ($i + 1) . ':' . mb_substr($line, 0, 200);
                    $n++;
                    if ($n >= self::MAX_GREP) {
                        break 2;
                    }
                }
            }
        }
        return ['ok' => true, 'output' => $lines ? implode("\n", $lines) : '(无匹配)'];
    }

    private static function toolRead($path)
    {
        $r = self::resolvePath($path, false);
        if (empty($r['ok'])) {
            return $r;
        }
        if (!is_file($r['abs'])) {
            return ['ok' => false, 'output' => '文件不存在'];
        }
        $txt = (string) file_get_contents($r['abs']);
        if (strlen($txt) > self::MAX_READ) {
            $txt = substr($txt, 0, self::MAX_READ) . "\n...[截断]";
        }
        return ['ok' => true, 'output' => $txt];
    }

    private static function toolWrite($path, $content)
    {
        if (strlen($content) > self::MAX_WRITE) {
            return ['ok' => false, 'output' => '内容过大'];
        }
        $r = self::resolvePath($path, true);
        if (empty($r['ok'])) {
            return $r;
        }
        $dir = dirname($r['abs']);
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            return ['ok' => false, 'output' => '无法创建目录'];
        }
        $ok = file_put_contents($r['abs'], $content) !== false;
        if (!$ok) {
            return ['ok' => false, 'output' => '写入失败'];
        }
        return [
            'ok' => true,
            'output' => '已写入 ' . $r['rel'] . ' (' . strlen($content) . ' bytes)',
            'files' => [$r['rel']],
        ];
    }

    private static function toolReplace($path, $old, $new)
    {
        $r = self::resolvePath($path, true);
        if (empty($r['ok'])) {
            return $r;
        }
        if (!is_file($r['abs'])) {
            return ['ok' => false, 'output' => '文件不存在'];
        }
        $txt = (string) file_get_contents($r['abs']);
        if ($old === '' || strpos($txt, $old) === false) {
            return ['ok' => false, 'output' => '未找到要替换的原文'];
        }
        $nxt = str_replace($old, $new, $txt, $cnt);
        if (strlen($nxt) > self::MAX_WRITE) {
            return ['ok' => false, 'output' => '替换后过大'];
        }
        file_put_contents($r['abs'], $nxt);
        return [
            'ok' => true,
            'output' => '替换 ' . $cnt . ' 处 ' . $r['rel'],
            'files' => [$r['rel']],
        ];
    }

    private static function toolInstall($pluginId)
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $pluginId)) {
            return ['ok' => false, 'output' => '非法 plugin_id'];
        }
        include_once rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/includes/plugin/PluginManager.php';
        $res = PluginManager::install($pluginId, true);
        $ok = is_array($res) && (int) $res['code'] === 1;
        return [
            'ok' => $ok,
            'output' => json_encode($res, JSON_UNESCAPED_UNICODE),
        ];
    }

    private static function toRel($abs)
    {
        $root = rtrim($_SERVER['DOCUMENT_ROOT'], '/');
        $abs = str_replace('\\', '/', $abs);
        if (strpos($abs, $root) === 0) {
            return ltrim(substr($abs, strlen($root)), '/');
        }
        return $abs;
    }

    private static function httpGetJson($url, $key)
    {
        if (!function_exists('curl_init')) {
            return ['code' => -1, 'msg' => '服务器未启用 curl'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPGET => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $key,
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false) {
            return ['code' => -1, 'msg' => '拉取模型失败: ' . $err];
        }
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            return ['code' => -1, 'msg' => '模型列表非 JSON (HTTP ' . $code . ')'];
        }
        if ($code >= 400) {
            $em = '';
            if (isset($json['error']['message'])) {
                $em = $json['error']['message'];
            } elseif (isset($json['msg'])) {
                $em = $json['msg'];
            }
            return ['code' => -1, 'msg' => '拉取模型失败: ' . ($em !== '' ? $em : ('HTTP ' . $code))];
        }
        return ['code' => 1, 'data' => $json];
    }

    private static function httpStream($url, $key, $payload)
    {
        if (!function_exists('curl_init')) {
            return ['code' => -1, 'msg' => '服务器未启用 curl'];
        }
        $state = [
            'buf' => '',
            'content' => '',
            'reasoning' => '',
            'tools' => [],
            'error' => '',
            'raw' => '',
            'sse' => false,
        ];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $key,
                'Accept: text/event-stream',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 180,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $data) use (&$state) {
            $state['raw'] .= $data;
            $state['buf'] .= str_replace("\r\n", "\n", $data);
            while (($nl = strpos($state['buf'], "\n")) !== false) {
                $line = trim(substr($state['buf'], 0, $nl));
                $state['buf'] = substr($state['buf'], $nl + 1);
                if ($line === '' || $line === 'data: [DONE]') {
                    continue;
                }
                if (strpos($line, 'data:') !== 0) {
                    continue;
                }
                $state['sse'] = true;
                $json = json_decode(trim(substr($line, 5)), true);
                if (!is_array($json)) {
                    continue;
                }
                if (!empty($json['error']['message'])) {
                    $state['error'] = $json['error']['message'];
                    continue;
                }
                $delta = [];
                if (isset($json['choices'][0]['delta']) && is_array($json['choices'][0]['delta'])) {
                    $delta = $json['choices'][0]['delta'];
                }
                if (!empty($delta['content']) && is_string($delta['content'])) {
                    $state['content'] .= $delta['content'];
                    self::sse('delta', ['text' => $delta['content']]);
                }
                $rc = '';
                if (!empty($delta['reasoning_content'])) {
                    $rc = (string) $delta['reasoning_content'];
                } elseif (!empty($delta['reasoning']) && is_string($delta['reasoning'])) {
                    $rc = $delta['reasoning'];
                }
                if ($rc !== '') {
                    $state['reasoning'] .= $rc;
                    self::sse('reasoning', ['text' => $rc]);
                }
                if (!empty($delta['tool_calls']) && is_array($delta['tool_calls'])) {
                    foreach ($delta['tool_calls'] as $tc) {
                        $idx = isset($tc['index']) ? (int) $tc['index'] : 0;
                        if (!isset($state['tools'][$idx])) {
                            $state['tools'][$idx] = [
                                'id' => '',
                                'type' => 'function',
                                'function' => ['name' => '', 'arguments' => ''],
                            ];
                        }
                        if (!empty($tc['id'])) {
                            $state['tools'][$idx]['id'] = $tc['id'];
                        }
                        if (!empty($tc['function']['name'])) {
                            $state['tools'][$idx]['function']['name'] .= $tc['function']['name'];
                        }
                        if (isset($tc['function']['arguments'])) {
                            $state['tools'][$idx]['function']['arguments'] .= (string) $tc['function']['arguments'];
                        }
                    }
                }
            }
            return strlen($data);
        });
        $ok = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($ok === false) {
            return ['code' => -1, 'msg' => '模型请求失败: ' . $err];
        }
        if (!$state['sse']) {
            $json = json_decode($state['raw'], true);
            if (!is_array($json)) {
                return ['code' => -1, 'msg' => '模型返回非流式数据 (HTTP ' . $code . ')'];
            }
            if ($code >= 400 || !empty($json['error'])) {
                $em = isset($json['error']['message']) ? $json['error']['message'] : ('HTTP ' . $code);
                return ['code' => -1, 'msg' => '模型错误: ' . $em];
            }
            if (empty($json['choices'][0]['message'])) {
                return ['code' => -1, 'msg' => '模型无 choices'];
            }
            $msg = $json['choices'][0]['message'];
            $txt = (string) ((isset($msg['content']) ? $msg['content'] : ''));
            if ($txt !== '') {
                self::sse('delta', ['text' => $txt]);
            }
            return ['code' => 1, 'data' => [
                'content' => $txt,
                'reasoning' => (string) ((isset($msg['reasoning_content']) ? $msg['reasoning_content'] : '')),
                'tool_calls' => (isset($msg['tool_calls']) ? $msg['tool_calls'] : []),
            ]];
        }
        if ($state['error'] !== '') {
            return ['code' => -1, 'msg' => '模型错误: ' . $state['error']];
        }
        ksort($state['tools']);
        $toolCalls = array_values($state['tools']);
        $toolCalls = array_values(array_filter($toolCalls, function ($t) {
            return !empty($t['function']['name']);
        }));
        return [
            'code' => 1,
            'data' => [
                'content' => $state['content'],
                'reasoning' => $state['reasoning'],
                'tool_calls' => $toolCalls,
            ],
        ];
    }

    private static function httpJson($url, $key, $payload)
    {
        if (!function_exists('curl_init')) {
            return ['code' => -1, 'msg' => '服务器未启用 curl'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $key,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 120,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false) {
            return ['code' => -1, 'msg' => '模型请求失败: ' . $err];
        }
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            return ['code' => -1, 'msg' => '模型返回非 JSON (HTTP ' . $code . ')'];
        }
        if ($code >= 400) {
            $em = '';
            if (isset($json['error']['message'])) {
                $em = $json['error']['message'];
            } elseif (isset($json['msg'])) {
                $em = $json['msg'];
            }
            return ['code' => -1, 'msg' => '模型错误: ' . ($em !== '' ? $em : ('HTTP ' . $code))];
        }
        if (empty($json['choices'][0])) {
            return ['code' => -1, 'msg' => '模型无 choices'];
        }
        return ['code' => 1, 'data' => $json['choices'][0]];
    }
}
