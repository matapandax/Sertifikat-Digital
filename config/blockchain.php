<?php

return [
    'enabled' => env('BLOCKCHAIN_ENABLED', false),
    'network' => env('BLOCKCHAIN_NETWORK', 'polygon-amoy'),
    'chain_id' => env('BLOCKCHAIN_CHAIN_ID', 80002),
    'rpc_url' => env('BLOCKCHAIN_RPC_URL'),
    'from_address' => env('BLOCKCHAIN_FROM_ADDRESS'),
    'to_address' => env('BLOCKCHAIN_TO_ADDRESS'),
    'gas' => env('BLOCKCHAIN_GAS', '0x186a0'),
    'explorer_url' => env('BLOCKCHAIN_EXPLORER_URL', 'https://amoy.polygonscan.com/tx/'),
    'timeout' => env('BLOCKCHAIN_TIMEOUT', 8),
];
