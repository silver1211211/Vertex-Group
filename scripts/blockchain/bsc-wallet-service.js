#!/usr/bin/env node
'use strict';
const { ethers } = require('ethers');
const ERC20=['function balanceOf(address) view returns(uint256)','function decimals() view returns(uint8)','function symbol() view returns(string)','function transfer(address,uint256) returns(bool)'];
function safeError(e){const m=String(e&&e.message||''),c=String(e&&e.code||'');if(m.includes('CHAIN_ID_MISMATCH'))return 'CHAIN_ID_MISMATCH';if(m.includes('INVALID_RPC'))return 'INVALID_RPC';if(c==='ETIMEDOUT'||c==='TIMEOUT'||/timeout/i.test(m))return 'RPC_TIMEOUT';if(/ECONNREFUSED|ENOTFOUND|EAI_AGAIN|fetch failed|network/i.test(m))return 'RPC_CONNECTION_FAILED';return ['INVALID_PRIVATE_KEY','INVALID_ADDRESS','INVALID_TOKEN','WALLET_MISMATCH','ASSET_DISABLED','INVALID_HASH','INVALID_OPERATION'].includes(m)?m:'BLOCKCHAIN_OPERATION_FAILED'}
function fail(code){process.stdout.write(JSON.stringify({ok:false,error:code}));process.exitCode=1}
async function input(){let s='';for await(const c of process.stdin){s+=c;if(s.length>65536)throw Error('INPUT_TOO_LARGE')}return JSON.parse(s||'{}')}
function provider(i){if(!/^https:\/\//i.test(i.rpcUrl||''))throw Error('INVALID_RPC');return new ethers.JsonRpcProvider(i.rpcUrl,Number(i.chainId),{staticNetwork:true})}
function wallet(key,p){if(!/^(0x)?[0-9a-f]{64}$/i.test(key||''))throw Error('INVALID_PRIVATE_KEY');return new ethers.Wallet(key.startsWith('0x')?key:'0x'+key,p)}
async function main(){const i=await input(),op=i.operation;
 if(op==='derive'){const w=wallet(i.privateKey);return {ok:true,address:w.address}}
 const p=provider(i);const n=await p.getNetwork();if(Number(n.chainId)!==Number(i.chainId))throw Error('CHAIN_ID_MISMATCH');
 if(op==='status'){if(!ethers.isAddress(i.address))throw Error('INVALID_ADDRESS');const b=await p.getBalance(i.address),block=await p.getBlockNumber();let token=null;
  if(i.tokenAddress){if(!ethers.isAddress(i.tokenAddress))throw Error('INVALID_TOKEN');const c=new ethers.Contract(i.tokenAddress,ERC20,p);const [raw,d,s]=await Promise.all([c.balanceOf(i.address),c.decimals(),c.symbol()]);token={symbol:s,decimals:Number(d),balance:ethers.formatUnits(raw,d)}}
  return {ok:true,address:ethers.getAddress(i.address),chainId:Number(n.chainId),blockNumber:block,bnbBalance:ethers.formatEther(b),token};}
 if(op==='send'){if(!ethers.isAddress(i.to)||!ethers.isAddress(i.expectedAddress))throw Error('INVALID_ADDRESS');const w=wallet(i.privateKey,p);if(w.address.toLowerCase()!==i.expectedAddress.toLowerCase())throw Error('WALLET_MISMATCH');
  const nonce=await p.getTransactionCount(w.address,'pending');let tx;
  if(i.asset==='BNB'){tx=await w.sendTransaction({to:i.to,value:ethers.parseEther(String(i.amount)),nonce});}
  else if(i.asset==='USDT'){if(!ethers.isAddress(i.tokenAddress))throw Error('INVALID_TOKEN');const c=new ethers.Contract(i.tokenAddress,ERC20,w),d=await c.decimals();tx=await c.transfer(i.to,ethers.parseUnits(String(i.amount),d),{nonce});}
  else throw Error('ASSET_DISABLED');return {ok:true,hash:tx.hash,nonce,from:w.address,to:ethers.getAddress(i.to)};}
 if(op==='receipt'){if(!/^0x[0-9a-f]{64}$/i.test(i.hash||''))throw Error('INVALID_HASH');const [r,block]=await Promise.all([p.getTransactionReceipt(i.hash),p.getBlockNumber()]);if(!r)return {ok:true,pending:true};return {ok:true,pending:false,status:Number(r.status),from:r.from,to:r.to,blockNumber:r.blockNumber,confirmations:Math.max(0,block-r.blockNumber+1),gasUsed:r.gasUsed.toString(),gasPrice:(r.gasPrice||0n).toString()};}
 throw Error('INVALID_OPERATION');}
main().then(r=>process.stdout.write(JSON.stringify(r))).catch(e=>fail(safeError(e)));
