-- Additive EVM network configuration. Reuses the existing encrypted treasury wallet.
-- Assets remain disabled until the configured RPC verifies bytecode, symbol and decimals.
INSERT IGNORE INTO blockchain_assets(symbol,network,chain_id,contract_address,decimals,is_native,minimum_withdrawal,enabled,verified_at) VALUES
 ('ETH','ethereum',1,NULL,18,1,0.001,0,NULL),
 ('USDT','ethereum',1,'0xdAC17F958D2ee523a2206206994597C13D831ec7',6,0,9,0,NULL),
 ('POL','polygon',137,NULL,18,1,0.01,0,NULL),
 ('USDT','polygon',137,'0xc2132D05D31c914a87C6611C10748AeB04B58e8F',6,0,9,0,NULL);
INSERT IGNORE INTO admin_settings(setting_key,setting_value,setting_description) VALUES
 ('ethereum_required_confirmations','12','Ethereum confirmations required before completion'),
 ('polygon_required_confirmations','64','Polygon confirmations required before completion'),
 ('ethereum_min_gas_eth','0.01','Low Ethereum gas warning threshold'),
 ('polygon_min_gas_pol','1','Low Polygon gas warning threshold');
