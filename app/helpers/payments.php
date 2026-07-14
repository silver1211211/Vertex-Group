<?php

/** Canonical OxaPay static-address network catalogue used by UI and API validation. */
function oxapay_static_networks(): array {
    return [
        'Tron' => ['label'=>'Tron','short'=>'TRC20','assets'=>'USDT / TRX','icon'=>'tron','color'=>'EF0027'],
        'BSC' => ['label'=>'BNB Chain','short'=>'BEP20','assets'=>'USDT / BNB / SHIB','icon'=>'bnbchain','color'=>'F0B90B'],
        'Ethereum' => ['label'=>'Ethereum','short'=>'ERC20','assets'=>'USDT / ETH / USDC','icon'=>'ethereum','color'=>'627EEA'],
        'Polygon' => ['label'=>'Polygon','short'=>'Polygon','assets'=>'USDT / POL / DAI','icon'=>'polygon','color'=>'8247E5'],
        'The Open Network' => ['label'=>'TON','short'=>'TON','assets'=>'USDT / TON / NOT / DOGS','icon'=>'ton','color'=>'0098EA'],
        'Bitcoin' => ['label'=>'Bitcoin','short'=>'BTC','assets'=>'BTC','icon'=>'bitcoin','color'=>'F7931A'],
        'Base' => ['label'=>'Base','short'=>'Base','assets'=>'ETH','icon'=>'base','color'=>'0052FF'],
        'Dogecoin' => ['label'=>'Dogecoin','short'=>'DOGE','assets'=>'DOGE','icon'=>'dogecoin','color'=>'C2A633'],
        'Litecoin' => ['label'=>'Litecoin','short'=>'LTC','assets'=>'LTC','icon'=>'litecoin','color'=>'A6A9AA'],
        'Solana' => ['label'=>'Solana','short'=>'SOL','assets'=>'SOL','icon'=>'solana','color'=>'9945FF'],
        'DigiByte' => ['label'=>'DigiByte','short'=>'DGB','assets'=>'DGB','icon'=>'digibyte','color'=>'0066CC'],
        'Monero' => ['label'=>'Monero','short'=>'XMR','assets'=>'XMR','icon'=>'monero','color'=>'FF6600'],
        'BitcoinCash' => ['label'=>'Bitcoin Cash','short'=>'BCH','assets'=>'BCH','icon'=>'bitcoincash','color'=>'0AC18E'],
    ];
}

/** OxaPay static-address assets exposed by the current supported-currencies API. */
function oxapay_static_assets(): array {
    return [
        ['currency'=>'BTC','name'=>'Bitcoin','network'=>'Bitcoin','network_label'=>'Bitcoin','icon'=>'bitcoin','color'=>'F7931A'],
        ['currency'=>'ETH','name'=>'Ethereum','network'=>'Ethereum','network_label'=>'ERC20','icon'=>'ethereum','color'=>'627EEA'],
        ['currency'=>'USDT','name'=>'Tether','network'=>'BSC','network_label'=>'BEP20','icon'=>'tether','color'=>'009393'],
        ['currency'=>'USDT','name'=>'Tether','network'=>'Ethereum','network_label'=>'ERC20','icon'=>'tether','color'=>'009393'],
        ['currency'=>'USDT','name'=>'Tether','network'=>'Tron','network_label'=>'TRC20','icon'=>'tether','color'=>'009393'],
        ['currency'=>'USDT','name'=>'Tether','network'=>'Polygon','network_label'=>'Polygon','icon'=>'tether','color'=>'009393'],
        ['currency'=>'USDT','name'=>'Tether','network'=>'The Open Network','network_label'=>'TON','icon'=>'tether','color'=>'009393'],
        ['currency'=>'USDC','name'=>'USD Coin','network'=>'Ethereum','network_label'=>'ERC20','icon'=>'circle','color'=>'2775CA'],
        ['currency'=>'BNB','name'=>'BNB','network'=>'BSC','network_label'=>'BEP20','icon'=>'bnbchain','color'=>'F0B90B'],
        ['currency'=>'DOGE','name'=>'Dogecoin','network'=>'Dogecoin','network_label'=>'Dogecoin','icon'=>'dogecoin','color'=>'C2A633'],
        ['currency'=>'POL','name'=>'Polygon','network'=>'Polygon','network_label'=>'Polygon','icon'=>'polygon','color'=>'8247E5'],
        ['currency'=>'LTC','name'=>'Litecoin','network'=>'Litecoin','network_label'=>'Litecoin','icon'=>'litecoin','color'=>'A6A9AA'],
        ['currency'=>'SOL','name'=>'Solana','network'=>'Solana','network_label'=>'Solana','icon'=>'solana','color'=>'9945FF'],
        ['currency'=>'TRX','name'=>'TRON','network'=>'Tron','network_label'=>'Tron','icon'=>'tron','color'=>'EF0027'],
        ['currency'=>'SHIB','name'=>'Shiba Inu','network'=>'BSC','network_label'=>'BEP20','icon'=>'shiba-inu','color'=>'FFA409'],
        ['currency'=>'TON','name'=>'Toncoin','network'=>'The Open Network','network_label'=>'TON','icon'=>'ton','color'=>'0098EA'],
        ['currency'=>'XMR','name'=>'Monero','network'=>'Monero','network_label'=>'Monero','icon'=>'monero','color'=>'FF6600'],
        ['currency'=>'DAI','name'=>'DAI','network'=>'Polygon','network_label'=>'Polygon','icon'=>'dai','color'=>'F5AC37'],
        ['currency'=>'BCH','name'=>'Bitcoin Cash','network'=>'BitcoinCash','network_label'=>'Bitcoin Cash','icon'=>'bitcoincash','color'=>'0AC18E'],
        ['currency'=>'NOT','name'=>'Notcoin','network'=>'The Open Network','network_label'=>'TON','icon'=>'ton','color'=>'111111'],
        ['currency'=>'DOGS','name'=>'DOGS','network'=>'The Open Network','network_label'=>'TON','icon'=>'ton','color'=>'3B82F6'],
        ['currency'=>'DGB','name'=>'DigiByte','network'=>'DigiByte','network_label'=>'DigiByte','icon'=>'digibyte','color'=>'0066CC'],
    ];
}

/** Reconstruct the pre-fee amount using BCMath, with no threshold-inflating round-up. */
function oxapay_gross_deposit(string $received, string $feePercentage, int $scale = 8): string {
    $received = preg_match('/^\d+(?:\.\d+)?$/', $received) ? $received : '0';
    $feePercentage = preg_match('/^\d+(?:\.\d+)?$/', $feePercentage) ? $feePercentage : '0';
    if (bccomp($received, '0', $scale) <= 0) return '0';
    $rate = bcdiv($feePercentage, '100', $scale + 4);
    $divisor = bcsub('1', $rate, $scale + 4);
    if (bccomp($divisor, '0', $scale + 4) <= 0) return '0';
    return bcdiv($received, $divisor, $scale);
}
