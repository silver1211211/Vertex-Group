UPDATE referral_settings SET commission_rate=CASE level WHEN 1 THEN 0.0500 WHEN 2 THEN 0.0200 WHEN 3 THEN 0.0100 ELSE commission_rate END WHERE level IN(1,2,3);

INSERT IGNORE INTO referral_deposit_qualifications(referred_user_id,qualifying_deposit_id,qualifying_amount,qualified_at)
SELECT pd.user_id,pd.id,COALESCE(pd.detected_amount,pd.amount),COALESCE(pd.completed_at,pd.created_at)
FROM pending_deposits pd
JOIN (SELECT user_id,MIN(id) first_id FROM pending_deposits WHERE status='completed' GROUP BY user_id) first_deposit ON first_deposit.first_id=pd.id
JOIN users u ON u.id=pd.user_id
WHERE u.referrer_id IS NOT NULL;

INSERT IGNORE INTO withdrawal_address_ownership(user_id,address_family,normalized_address,display_address,locked_from_withdrawal_id,locked_at,last_successful_withdrawal_at)
SELECT w.user_id,
 CASE WHEN UPPER(w.network) IN('BEP20','BSC','BNB','ERC20','ETH','ETHEREUM','POLYGON','POL') THEN 'EVM' WHEN UPPER(w.network) IN('TRC20','TRX','TRON') THEN 'TRON' ELSE UPPER(w.network) END,
 CASE WHEN UPPER(w.network) IN('BEP20','BSC','BNB','ERC20','ETH','ETHEREUM','POLYGON','POL') THEN LOWER(w.destination_address) ELSE w.destination_address END,
 w.destination_address,w.id,COALESCE(w.completed_at,w.requested_at),COALESCE(w.completed_at,w.requested_at)
FROM withdrawals w WHERE w.status='completed';
