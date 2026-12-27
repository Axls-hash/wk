<?php

if (!defined('IN_APP')) { http_response_code(403); exit; }
function full_charge_activity($money, $uid)
{
    global $DB, $conf;
    if (!$DB || !is_object($DB)) {
        return false;
    }

    $full_charge_activity_rules = json_decode($conf['full_charge_activity_rules'], true);

    if (empty($full_charge_activity_rules) || !is_array($full_charge_activity_rules)) {
        return false;
    }
    $eligibleRules = array();
    foreach ($full_charge_activity_rules as $rule) {
        if (isset($rule['charge_amount']) && $rule['charge_amount'] <= $money) {
            $eligibleRules[] = $rule;
        }
    }

    if (empty($eligibleRules)) {
        return false;
    }

    $bestRule = $eligibleRules[0];
    foreach ($eligibleRules as $rule) {
        if ($rule['charge_amount'] > $bestRule['charge_amount']) {
            $bestRule = $rule;
        }
    }

    $userData = $DB->get('user', array('money'), array('id' => $uid));
    $beforeAmount = (isset($userData['money']) && is_numeric($userData['money'])) ? (float)$userData['money'] : 0;

    userBalanceOperation($uid, +$bestRule['gift_amount']);
    $afterAmount = $beforeAmount + (float)$bestRule['gift_amount'];

    userlog(
        '余额满充赠送',
        '充值金额：' . number_format($money, 2) . '元，触发满充活动' .
            '，满充要求：' . number_format($bestRule['charge_amount'], 2) . '元' .
            '，赠送金额：' . number_format($bestRule['gift_amount'], 2) . '元' .
            '，赠送前余额：' . number_format($beforeAmount, 2) . '元' .
            '，赠送后余额：' . number_format($afterAmount, 2) . '元',
        +(float)$bestRule['gift_amount'], $uid
    );
    return true;
}
