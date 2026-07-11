'use strict';
const {spawnSync}=require('child_process'),path=require('path'),{Wallet}=require('ethers');const svc=path.join(__dirname,'bsc-wallet-service.js');
function run(input){return spawnSync(process.execPath,[svc],{input:JSON.stringify(input),encoding:'utf8'});}
let r=run({operation:'derive',privateKey:'invalid'});if(r.status===0)throw Error('invalid key accepted');let j=JSON.parse(r.stdout);if(j.error!=='INVALID_PRIVATE_KEY')throw Error('unsafe invalid-key result');
r=run({operation:'send',privateKey:'x',rpcUrl:'http://insecure',chainId:97});if(r.status===0)throw Error('insecure RPC accepted');
const ephemeral=Wallet.createRandom();r=run({operation:'derive',privateKey:ephemeral.privateKey});j=JSON.parse(r.stdout);if(!j.ok||j.address!==ephemeral.address)throw Error('valid runtime key derivation failed');
console.log('wallet-service validation tests: PASS');
