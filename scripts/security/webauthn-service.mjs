#!/usr/bin/env node
import {verifyRegistrationResponse,verifyAuthenticationResponse} from '@simplewebauthn/server';
let body='';for await(const chunk of process.stdin){body+=chunk;if(body.length>262144)throw new Error('INPUT_TOO_LARGE')}
const input=JSON.parse(body||'{}');
function output(value,code=0){process.stdout.write(JSON.stringify(value));process.exitCode=code}
try{
 if(!input.expectedOrigin?.startsWith('https://')||!input.expectedRPID||input.expectedOrigin!==`https://${input.expectedRPID}`)throw new Error('ORIGIN_CONFIGURATION_INVALID');
 if(input.operation==='verifyRegistration'){
  const result=await verifyRegistrationResponse({response:input.response,expectedChallenge:input.expectedChallenge,expectedOrigin:input.expectedOrigin,expectedRPID:input.expectedRPID,requireUserVerification:true});
  if(!result.verified)throw new Error('VERIFICATION_FAILED');const info=result.registrationInfo;
  output({ok:true,credential:{id:info.credential.id,publicKey:Buffer.from(info.credential.publicKey).toString('base64url'),counter:info.credential.counter,transports:info.credential.transports||[],aaguid:info.aaguid,deviceType:info.credentialDeviceType,backedUp:info.credentialBackedUp,userVerified:info.userVerified}});
 }else if(input.operation==='verifyAuthentication'){
  const credential={id:input.credential.id,publicKey:Buffer.from(input.credential.publicKey,'base64url'),counter:Number(input.credential.counter||0),transports:input.credential.transports||[]};
  const result=await verifyAuthenticationResponse({response:input.response,expectedChallenge:input.expectedChallenge,expectedOrigin:input.expectedOrigin,expectedRPID:input.expectedRPID,credential,requireUserVerification:true});
  if(!result.verified||!result.authenticationInfo.userVerified)throw new Error('VERIFICATION_FAILED');output({ok:true,newCounter:result.authenticationInfo.newCounter,backedUp:result.authenticationInfo.credentialBackedUp});
 }else throw new Error('INVALID_OPERATION');
}catch(error){const message=String(error?.message||'').toLowerCase();const safe=['ORIGIN_CONFIGURATION_INVALID','VERIFICATION_FAILED','INVALID_OPERATION','INPUT_TOO_LARGE'].includes(error.message)?error.message:(message.includes('origin')?'WRONG_ORIGIN':(message.includes('relying party')||message.includes('rp id')||message.includes('rpid')?'WRONG_RP':(message.includes('counter')?'REPLAY_COUNTER_REJECTED':'WEBAUTHN_VERIFICATION_FAILED')));output({ok:false,error:safe},1)}
