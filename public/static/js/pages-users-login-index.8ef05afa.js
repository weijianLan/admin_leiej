(window["webpackJsonp"]=window["webpackJsonp"]||[]).push([["pages-users-login-index"],{"0ab9":function(e,t,n){"use strict";(function(e,r){var a=n("4ea4");n("99af"),n("4160"),n("caad"),n("c975"),n("a9e3"),n("4fad"),n("b64b"),n("131a"),n("d3b7"),n("ac1f"),n("25f0"),n("2532"),n("5319"),n("1276"),n("159b"),Object.defineProperty(t,"__esModule",{value:!0}),t.areCookiesEnabled=B,t.async=he,t.calculateBackoffMillis=Te,t.contains=ee,t.createMockUserToken=A,t.createSubscribe=de,t.deepCopy=k,t.deepEqual=ae,t.deepExtend=I,t.errorPrefix=ge,t.extractQuerystring=ce,t.getGlobal=V,t.getModularInstance=Pe,t.getUA=E,t.isBrowser=O,t.isBrowserExtension=P,t.isElectron=N,t.isEmpty=ne,t.isIE=D,t.isIndexedDBAvailable=j,t.isMobileCordova=T,t.isNode=S,t.isNodeSdk=L,t.isReactNative=C,t.isSafari=U,t.isUWP=M,t.jsonEval=q,t.map=re,t.ordinal=Se,t.promiseWithTimeout=oe,t.querystring=ue,t.querystringDecode=se,t.safeGet=te,t.stringify=K,t.validateCallback=ye,t.validateContextObject=be,t.validateIndexedDBOpenable=F,t.validateNamespace=_e,t.validateArgCount=t.uuidv4=t.stringToByteArray=t.stringLength=t.issuedAtTime=t.isValidTimestamp=t.isValidFormat=t.isAdmin=t.decode=t.base64urlEncodeWithoutPadding=t.base64Encode=t.base64Decode=t.base64=t.assertionError=t.assert=t.Sha1=t.RANDOM_FACTOR=t.MAX_VALUE_MILLIS=t.FirebaseError=t.ErrorFactory=t.Deferred=t.CONSTANTS=void 0;var i=a(n("b85c")),o=a(n("3835")),u=a(n("257e")),s=a(n("262e")),c=a(n("2caf")),l=a(n("9072")),d=a(n("d4ec")),f=a(n("bee2")),h={NODE_CLIENT:!1,NODE_ADMIN:!1,SDK_VERSION:"${JSCORE_VERSION}"};
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
t.CONSTANTS=h;var p=function(e,t){if(!e)throw m(t)};t.assert=p;var m=function(e){return new Error("Firebase Database ("+h.SDK_VERSION+") INTERNAL ASSERT FAILED: "+e)};
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.assertionError=m;var v=function(e){for(var t=[],n=0,r=0;r<e.length;r++){var a=e.charCodeAt(r);a<128?t[n++]=a:a<2048?(t[n++]=a>>6|192,t[n++]=63&a|128):55296===(64512&a)&&r+1<e.length&&56320===(64512&e.charCodeAt(r+1))?(a=65536+((1023&a)<<10)+(1023&e.charCodeAt(++r)),t[n++]=a>>18|240,t[n++]=a>>12&63|128,t[n++]=a>>6&63|128,t[n++]=63&a|128):(t[n++]=a>>12|224,t[n++]=a>>6&63|128,t[n++]=63&a|128)}return t},g=function(e){var t=[],n=0,r=0;while(n<e.length){var a=e[n++];if(a<128)t[r++]=String.fromCharCode(a);else if(a>191&&a<224){var i=e[n++];t[r++]=String.fromCharCode((31&a)<<6|63&i)}else if(a>239&&a<365){var o=e[n++],u=e[n++],s=e[n++],c=((7&a)<<18|(63&o)<<12|(63&u)<<6|63&s)-65536;t[r++]=String.fromCharCode(55296+(c>>10)),t[r++]=String.fromCharCode(56320+(1023&c))}else{var l=e[n++],d=e[n++];t[r++]=String.fromCharCode((15&a)<<12|(63&l)<<6|63&d)}}return t.join("")},_={byteToCharMap_:null,charToByteMap_:null,byteToCharMapWebSafe_:null,charToByteMapWebSafe_:null,ENCODED_VALS_BASE:"ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789",get ENCODED_VALS(){return this.ENCODED_VALS_BASE+"+/="},get ENCODED_VALS_WEBSAFE(){return this.ENCODED_VALS_BASE+"-_."},HAS_NATIVE_SUPPORT:"function"===typeof atob,encodeByteArray:function(e,t){if(!Array.isArray(e))throw Error("encodeByteArray takes an array as a parameter");this.init_();for(var n=t?this.byteToCharMapWebSafe_:this.byteToCharMap_,r=[],a=0;a<e.length;a+=3){var i=e[a],o=a+1<e.length,u=o?e[a+1]:0,s=a+2<e.length,c=s?e[a+2]:0,l=i>>2,d=(3&i)<<4|u>>4,f=(15&u)<<2|c>>6,h=63&c;s||(h=64,o||(f=64)),r.push(n[l],n[d],n[f],n[h])}return r.join("")},encodeString:function(e,t){return this.HAS_NATIVE_SUPPORT&&!t?btoa(e):this.encodeByteArray(v(e),t)},decodeString:function(e,t){return this.HAS_NATIVE_SUPPORT&&!t?atob(e):g(this.decodeStringToByteArray(e,t))},decodeStringToByteArray:function(e,t){this.init_();for(var n=t?this.charToByteMapWebSafe_:this.charToByteMap_,r=[],a=0;a<e.length;){var i=n[e.charAt(a++)],o=a<e.length,u=o?n[e.charAt(a)]:0;++a;var s=a<e.length,c=s?n[e.charAt(a)]:64;++a;var l=a<e.length,d=l?n[e.charAt(a)]:64;if(++a,null==i||null==u||null==c||null==d)throw Error();var f=i<<2|u>>4;if(r.push(f),64!==c){var h=u<<4&240|c>>2;if(r.push(h),64!==d){var p=c<<6&192|d;r.push(p)}}}return r},init_:function(){if(!this.byteToCharMap_){this.byteToCharMap_={},this.charToByteMap_={},this.byteToCharMapWebSafe_={},this.charToByteMapWebSafe_={};for(var e=0;e<this.ENCODED_VALS.length;e++)this.byteToCharMap_[e]=this.ENCODED_VALS.charAt(e),this.charToByteMap_[this.byteToCharMap_[e]]=e,this.byteToCharMapWebSafe_[e]=this.ENCODED_VALS_WEBSAFE.charAt(e),this.charToByteMapWebSafe_[this.byteToCharMapWebSafe_[e]]=e,e>=this.ENCODED_VALS_BASE.length&&(this.charToByteMap_[this.ENCODED_VALS_WEBSAFE.charAt(e)]=e,this.charToByteMapWebSafe_[this.ENCODED_VALS.charAt(e)]=e)}}};t.base64=_;var y=function(e){var t=v(e);return _.encodeByteArray(t,!0)};t.base64Encode=y;var b=function(e){return y(e).replace(/\./g,"")};t.base64urlEncodeWithoutPadding=b;var w=function(t){try{return _.decodeString(t,!0)}catch(n){e("error","base64Decode failed: ",n," at node_modules/@firebase/util/dist/index.esm2017.js:373")}return null};
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function k(e){return I(void 0,e)}function I(e,t){if(!(t instanceof Object))return t;switch(t.constructor){case Date:var n=t;return new Date(n.getTime());case Object:void 0===e&&(e={});break;case Array:e=[];break;default:return t}for(var r in t)t.hasOwnProperty(r)&&x(r)&&(e[r]=I(e[r],t[r]));return e}function x(e){return"__proto__"!==e}
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.base64Decode=w;var R=function(){function e(){var t=this;(0,d.default)(this,e),this.reject=function(){},this.resolve=function(){},this.promise=new Promise((function(e,n){t.resolve=e,t.reject=n}))}return(0,f.default)(e,[{key:"wrapCallback",value:function(e){var t=this;return function(n,r){n?t.reject(n):t.resolve(r),"function"===typeof e&&(t.promise.catch((function(){})),1===e.length?e(n):e(n,r))}}}]),e}();
/**
 * @license
 * Copyright 2021 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function A(e,t){if(e.uid)throw new Error('The "uid" field is no longer supported by mockUserToken. Please use "sub" instead for Firebase Auth User ID.');var n={alg:"none",type:"JWT"},r=t||"demo-project",a=e.iat||0,i=e.sub||e.user_id;if(!i)throw new Error("mockUserToken must contain 'sub' or 'user_id' field!");var o=Object.assign({iss:"https://securetoken.google.com/".concat(r),aud:r,iat:a,exp:a+3600,auth_time:a,sub:i,user_id:i,firebase:{sign_in_provider:"custom",identities:{}}},e),u="";return[b(JSON.stringify(n)),b(JSON.stringify(o)),u].join(".")}
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function E(){return"undefined"!==typeof navigator&&"string"===typeof navigator["userAgent"]?navigator["userAgent"]:""}function T(){return"undefined"!==typeof window&&!!(window["cordova"]||window["phonegap"]||window["PhoneGap"])&&/ios|iphone|ipod|ipad|android|blackberry|iemobile/i.test(E())}function S(){try{return"[object process]"===Object.prototype.toString.call(r.process)}catch(e){return!1}}function O(){return"object"===typeof self&&self.self===self}function P(){var e="object"===typeof chrome?chrome.runtime:"object"===typeof browser?browser.runtime:void 0;return"object"===typeof e&&void 0!==e.id}function C(){return"object"===typeof navigator&&"ReactNative"===navigator["product"]}function N(){return E().indexOf("Electron/")>=0}function D(){var e=E();return e.indexOf("MSIE ")>=0||e.indexOf("Trident/")>=0}function M(){return E().indexOf("MSAppHost/")>=0}function L(){return!0===h.NODE_CLIENT||!0===h.NODE_ADMIN}function U(){return!S()&&navigator.userAgent.includes("Safari")&&!navigator.userAgent.includes("Chrome")}function j(){return"object"===typeof indexedDB}function F(){return new Promise((function(e,t){try{var n=!0,r="validate-browser-context-for-indexeddb-analytics-module",a=self.indexedDB.open(r);a.onsuccess=function(){a.result.close(),n||self.indexedDB.deleteDatabase(r),e(!0)},a.onupgradeneeded=function(){n=!1},a.onerror=function(){var e;t((null===(e=a.error)||void 0===e?void 0:e.message)||"")}}catch(i){t(i)}}))}function B(){return!("undefined"===typeof navigator||!navigator.cookieEnabled)}function V(){if("undefined"!==typeof self)return self;if("undefined"!==typeof window)return window;if("undefined"!==typeof r)return r;throw new Error("Unable to locate global object.")}
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.Deferred=R;var z="FirebaseError",$=function(e){(0,s.default)(n,e);var t=(0,c.default)(n);function n(e,r,a){var i;return(0,d.default)(this,n),i=t.call(this,r),i.code=e,i.customData=a,i.name=z,Object.setPrototypeOf((0,u.default)(i),n.prototype),Error.captureStackTrace&&Error.captureStackTrace((0,u.default)(i),W.prototype.create),i}return n}((0,l.default)(Error));t.FirebaseError=$;var W=function(){function e(t,n,r){(0,d.default)(this,e),this.service=t,this.serviceName=n,this.errors=r}return(0,f.default)(e,[{key:"create",value:function(e){var t=(arguments.length<=1?void 0:arguments[1])||{},n="".concat(this.service,"/").concat(e),r=this.errors[e],a=r?H(r,t):"Error",i="".concat(this.serviceName,": ").concat(a," (").concat(n,")."),o=new $(n,i,t);return o}}]),e}();function H(e,t){return e.replace(G,(function(e,n){var r=t[n];return null!=r?String(r):"<".concat(n,"?>")}))}t.ErrorFactory=W;var G=/\{\$([^}]+)}/g;
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function q(e){return JSON.parse(e)}function K(e){return JSON.stringify(e)}
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var J=function(e){var t={},n={},r={},a="";try{var i=e.split(".");t=q(w(i[0])||""),n=q(w(i[1])||""),a=i[2],r=n["d"]||{},delete n["d"]}catch(o){}return{header:t,claims:n,data:r,signature:a}};t.decode=J;var Y=function(e){var t=J(e).claims,n=Math.floor((new Date).getTime()/1e3),r=0,a=0;return"object"===typeof t&&(t.hasOwnProperty("nbf")?r=t["nbf"]:t.hasOwnProperty("iat")&&(r=t["iat"]),a=t.hasOwnProperty("exp")?t["exp"]:r+86400),!!n&&!!r&&!!a&&n>=r&&n<=a};t.isValidTimestamp=Y;var X=function(e){var t=J(e).claims;return"object"===typeof t&&t.hasOwnProperty("iat")?t["iat"]:null};t.issuedAtTime=X;var Z=function(e){var t=J(e),n=t.claims;return!!n&&"object"===typeof n&&n.hasOwnProperty("iat")};t.isValidFormat=Z;var Q=function(e){var t=J(e).claims;return"object"===typeof t&&!0===t["admin"]};
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function ee(e,t){return Object.prototype.hasOwnProperty.call(e,t)}function te(e,t){return Object.prototype.hasOwnProperty.call(e,t)?e[t]:void 0}function ne(e){for(var t in e)if(Object.prototype.hasOwnProperty.call(e,t))return!1;return!0}function re(e,t,n){var r={};for(var a in e)Object.prototype.hasOwnProperty.call(e,a)&&(r[a]=t.call(n,e[a],a,e));return r}function ae(e,t){if(e===t)return!0;for(var n=Object.keys(e),r=Object.keys(t),a=0,i=n;a<i.length;a++){var o=i[a];if(!r.includes(o))return!1;var u=e[o],s=t[o];if(ie(u)&&ie(s)){if(!ae(u,s))return!1}else if(u!==s)return!1}for(var c=0,l=r;c<l.length;c++){var d=l[c];if(!n.includes(d))return!1}return!0}function ie(e){return null!==e&&"object"===typeof e}
/**
 * @license
 * Copyright 2022 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function oe(e){var t=arguments.length>1&&void 0!==arguments[1]?arguments[1]:2e3,n=new R;return setTimeout((function(){return n.reject("timeout!")}),t),e.then(n.resolve,n.reject),n.promise}
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function ue(e){for(var t=[],n=function(){var e=(0,o.default)(a[r],2),n=e[0],i=e[1];Array.isArray(i)?i.forEach((function(e){t.push(encodeURIComponent(n)+"="+encodeURIComponent(e))})):t.push(encodeURIComponent(n)+"="+encodeURIComponent(i))},r=0,a=Object.entries(e);r<a.length;r++)n();return t.length?"&"+t.join("&"):""}function se(e){var t={},n=e.replace(/^\?/,"").split("&");return n.forEach((function(e){if(e){var n=e.split("="),r=(0,o.default)(n,2),a=r[0],i=r[1];t[decodeURIComponent(a)]=decodeURIComponent(i)}})),t}function ce(e){var t=e.indexOf("?");if(!t)return"";var n=e.indexOf("#",t);return e.substring(t,n>0?n:void 0)}
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.isAdmin=Q;var le=function(){function e(){(0,d.default)(this,e),this.chain_=[],this.buf_=[],this.W_=[],this.pad_=[],this.inbuf_=0,this.total_=0,this.blockSize=64,this.pad_[0]=128;for(var t=1;t<this.blockSize;++t)this.pad_[t]=0;this.reset()}return(0,f.default)(e,[{key:"reset",value:function(){this.chain_[0]=1732584193,this.chain_[1]=4023233417,this.chain_[2]=2562383102,this.chain_[3]=271733878,this.chain_[4]=3285377520,this.inbuf_=0,this.total_=0}},{key:"compress_",value:function(e,t){t||(t=0);var n=this.W_;if("string"===typeof e)for(var r=0;r<16;r++)n[r]=e.charCodeAt(t)<<24|e.charCodeAt(t+1)<<16|e.charCodeAt(t+2)<<8|e.charCodeAt(t+3),t+=4;else for(var a=0;a<16;a++)n[a]=e[t]<<24|e[t+1]<<16|e[t+2]<<8|e[t+3],t+=4;for(var i=16;i<80;i++){var o=n[i-3]^n[i-8]^n[i-14]^n[i-16];n[i]=4294967295&(o<<1|o>>>31)}for(var u,s,c=this.chain_[0],l=this.chain_[1],d=this.chain_[2],f=this.chain_[3],h=this.chain_[4],p=0;p<80;p++){p<40?p<20?(u=f^l&(d^f),s=1518500249):(u=l^d^f,s=1859775393):p<60?(u=l&d|f&(l|d),s=2400959708):(u=l^d^f,s=3395469782);var m=(c<<5|c>>>27)+u+h+s+n[p]&4294967295;h=f,f=d,d=4294967295&(l<<30|l>>>2),l=c,c=m}this.chain_[0]=this.chain_[0]+c&4294967295,this.chain_[1]=this.chain_[1]+l&4294967295,this.chain_[2]=this.chain_[2]+d&4294967295,this.chain_[3]=this.chain_[3]+f&4294967295,this.chain_[4]=this.chain_[4]+h&4294967295}},{key:"update",value:function(e,t){if(null!=e){void 0===t&&(t=e.length);var n=t-this.blockSize,r=0,a=this.buf_,i=this.inbuf_;while(r<t){if(0===i)while(r<=n)this.compress_(e,r),r+=this.blockSize;if("string"===typeof e){while(r<t)if(a[i]=e.charCodeAt(r),++i,++r,i===this.blockSize){this.compress_(a),i=0;break}}else while(r<t)if(a[i]=e[r],++i,++r,i===this.blockSize){this.compress_(a),i=0;break}}this.inbuf_=i,this.total_+=t}}},{key:"digest",value:function(){var e=[],t=8*this.total_;this.inbuf_<56?this.update(this.pad_,56-this.inbuf_):this.update(this.pad_,this.blockSize-(this.inbuf_-56));for(var n=this.blockSize-1;n>=56;n--)this.buf_[n]=255&t,t/=256;this.compress_(this.buf_);for(var r=0,a=0;a<5;a++)for(var i=24;i>=0;i-=8)e[r]=this.chain_[a]>>i&255,++r;return e}}]),e}();function de(e,t){var n=new fe(e,t);return n.subscribe.bind(n)}t.Sha1=le;var fe=function(){function t(e,n){var r=this;(0,d.default)(this,t),this.observers=[],this.unsubscribes=[],this.observerCount=0,this.task=Promise.resolve(),this.finalized=!1,this.onNoObservers=n,this.task.then((function(){e(r)})).catch((function(e){r.error(e)}))}return(0,f.default)(t,[{key:"next",value:function(e){this.forEachObserver((function(t){t.next(e)}))}},{key:"error",value:function(e){this.forEachObserver((function(t){t.error(e)})),this.close(e)}},{key:"complete",value:function(){this.forEachObserver((function(e){e.complete()})),this.close()}},{key:"subscribe",value:function(e,t,n){var r,a=this;if(void 0===e&&void 0===t&&void 0===n)throw new Error("Missing Observer.");r=pe(e,["next","error","complete"])?e:{next:e,error:t,complete:n},void 0===r.next&&(r.next=me),void 0===r.error&&(r.error=me),void 0===r.complete&&(r.complete=me);var i=this.unsubscribeOne.bind(this,this.observers.length);return this.finalized&&this.task.then((function(){try{a.finalError?r.error(a.finalError):r.complete()}catch(e){}})),this.observers.push(r),i}},{key:"unsubscribeOne",value:function(e){void 0!==this.observers&&void 0!==this.observers[e]&&(delete this.observers[e],this.observerCount-=1,0===this.observerCount&&void 0!==this.onNoObservers&&this.onNoObservers(this))}},{key:"forEachObserver",value:function(e){if(!this.finalized)for(var t=0;t<this.observers.length;t++)this.sendOne(t,e)}},{key:"sendOne",value:function(t,n){var r=this;this.task.then((function(){if(void 0!==r.observers&&void 0!==r.observers[t])try{n(r.observers[t])}catch(a){"undefined"!==typeof console&&console.error&&e("error",a," at node_modules/@firebase/util/dist/index.esm2017.js:1558")}}))}},{key:"close",value:function(e){var t=this;this.finalized||(this.finalized=!0,void 0!==e&&(this.finalError=e),this.task.then((function(){t.observers=void 0,t.onNoObservers=void 0})))}}]),t}();function he(e,t){return function(){for(var n=arguments.length,r=new Array(n),a=0;a<n;a++)r[a]=arguments[a];Promise.resolve(!0).then((function(){e.apply(void 0,r)})).catch((function(e){t&&t(e)}))}}function pe(e,t){if("object"!==typeof e||null===e)return!1;var n,r=(0,i.default)(t);try{for(r.s();!(n=r.n()).done;){var a=n.value;if(a in e&&"function"===typeof e[a])return!0}}catch(o){r.e(o)}finally{r.f()}return!1}function me(){}
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var ve=function(e,t,n,r){var a;if(r<t?a="at least "+t:r>n&&(a=0===n?"none":"no more than "+n),a){var i=e+" failed: Was called with "+r+(1===r?" argument.":" arguments.")+" Expects "+a+".";throw new Error(i)}};function ge(e,t){return"".concat(e," failed: ").concat(t," argument ")}function _e(e,t,n){if((!n||t)&&"string"!==typeof t)throw new Error(ge(e,"namespace")+"must be a valid firebase namespace.")}function ye(e,t,n,r){if((!r||n)&&"function"!==typeof n)throw new Error(ge(e,t)+"must be a valid function.")}function be(e,t,n,r){if((!r||n)&&("object"!==typeof n||null===n))throw new Error(ge(e,t)+"must be a valid context object.")}
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.validateArgCount=ve;var we=function(e){for(var t=[],n=0,r=0;r<e.length;r++){var a=e.charCodeAt(r);if(a>=55296&&a<=56319){var i=a-55296;r++,p(r<e.length,"Surrogate pair missing trail surrogate.");var o=e.charCodeAt(r)-56320;a=65536+(i<<10)+o}a<128?t[n++]=a:a<2048?(t[n++]=a>>6|192,t[n++]=63&a|128):a<65536?(t[n++]=a>>12|224,t[n++]=a>>6&63|128,t[n++]=63&a|128):(t[n++]=a>>18|240,t[n++]=a>>12&63|128,t[n++]=a>>6&63|128,t[n++]=63&a|128)}return t};t.stringToByteArray=we;var ke=function(e){for(var t=0,n=0;n<e.length;n++){var r=e.charCodeAt(n);r<128?t++:r<2048?t+=2:r>=55296&&r<=56319?(t+=4,n++):t+=3}return t};
/**
 * @license
 * Copyright 2022 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.stringLength=ke;var Ie=function(){return"xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g,(function(e){var t=16*Math.random()|0,n="x"===e?t:3&t|8;return n.toString(16)}))};
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.uuidv4=Ie;var xe=1e3,Re=2,Ae=144e5;t.MAX_VALUE_MILLIS=Ae;var Ee=.5;function Te(e){var t=arguments.length>1&&void 0!==arguments[1]?arguments[1]:xe,n=arguments.length>2&&void 0!==arguments[2]?arguments[2]:Re,r=t*Math.pow(n,e),a=Math.round(Ee*r*(Math.random()-.5)*2);return Math.min(Ae,r+a)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Se(e){return Number.isFinite(e)?e+Oe(e):"".concat(e)}function Oe(e){e=Math.abs(e);var t=e%100;if(t>=10&&t<=20)return"th";var n=e%10;return 1===n?"st":2===n?"nd":3===n?"rd":"th"}
/**
 * @license
 * Copyright 2021 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Pe(e){return e&&e._delegate?e._delegate:e}t.RANDOM_FACTOR=Ee}).call(this,n("0de9")["log"],n("c8ba"))},"0ccb":function(e,t,n){var r=n("50c4"),a=n("1148"),i=n("1d80"),o=Math.ceil,u=function(e){return function(t,n,u){var s,c,l=String(i(t)),d=l.length,f=void 0===u?" ":String(u),h=r(n);return h<=d||""==f?l:(s=h-d,c=a.call(f,o(s/f.length)),c.length>s&&(c=c.slice(0,s)),e?l+c:c+l)}};e.exports={start:u(!1),end:u(!0)}},"10d1":function(e,t,n){"use strict";var r,a=n("da84"),i=n("e2cc"),o=n("f183"),u=n("6d61"),s=n("acac"),c=n("861d"),l=n("69f3").enforce,d=n("7f9a"),f=!a.ActiveXObject&&"ActiveXObject"in a,h=Object.isExtensible,p=function(e){return function(){return e(this,arguments.length?arguments[0]:void 0)}},m=e.exports=u("WeakMap",p,s);if(d&&f){r=s.getConstructor(p,"WeakMap",!0),o.REQUIRED=!0;var v=m.prototype,g=v["delete"],_=v.has,y=v.get,b=v.set;i(v,{delete:function(e){if(c(e)&&!h(e)){var t=l(this);return t.frozen||(t.frozen=new r),g.call(this,e)||t.frozen["delete"](e)}return g.call(this,e)},has:function(e){if(c(e)&&!h(e)){var t=l(this);return t.frozen||(t.frozen=new r),_.call(this,e)||t.frozen.has(e)}return _.call(this,e)},get:function(e){if(c(e)&&!h(e)){var t=l(this);return t.frozen||(t.frozen=new r),_.call(this,e)?y.call(this,e):t.frozen.get(e)}return y.call(this,e)},set:function(e,t){if(c(e)&&!h(e)){var n=l(this);n.frozen||(n.frozen=new r),_.call(this,e)?b.call(this,e,t):n.frozen.set(e,t)}else b.call(this,e,t);return this}})}},1136:function(e,t,n){"use strict";n("99af"),n("caad"),n("45fc"),n("4e82"),n("d3b7"),n("2532"),n("3ca3"),n("10d1"),n("ddb0"),Object.defineProperty(t,"__esModule",{value:!0}),t.r=v,t.w=y,t.u=t.i=t.a=void 0;var r,a,i=function(e,t){return t.some((function(t){return e instanceof t}))};function o(){return r||(r=[IDBDatabase,IDBObjectStore,IDBIndex,IDBCursor,IDBTransaction])}function u(){return a||(a=[IDBCursor.prototype.advance,IDBCursor.prototype.continue,IDBCursor.prototype.continuePrimaryKey])}t.i=i;var s=new WeakMap,c=new WeakMap,l=new WeakMap,d=new WeakMap,f=new WeakMap;function h(e){var t=new Promise((function(t,n){var r=function(){e.removeEventListener("success",a),e.removeEventListener("error",i)},a=function(){t(y(e.result)),r()},i=function(){n(e.error),r()};e.addEventListener("success",a),e.addEventListener("error",i)}));return t.then((function(t){t instanceof IDBCursor&&s.set(t,e)})).catch((function(){})),f.set(t,e),t}function p(e){if(!c.has(e)){var t=new Promise((function(t,n){var r=function(){e.removeEventListener("complete",a),e.removeEventListener("error",i),e.removeEventListener("abort",i)},a=function(){t(),r()},i=function(){n(e.error||new DOMException("AbortError","AbortError")),r()};e.addEventListener("complete",a),e.addEventListener("error",i),e.addEventListener("abort",i)}));c.set(e,t)}}t.a=f;var m={get:function(e,t,n){if(e instanceof IDBTransaction){if("done"===t)return c.get(e);if("objectStoreNames"===t)return e.objectStoreNames||l.get(e);if("store"===t)return n.objectStoreNames[1]?void 0:n.objectStore(n.objectStoreNames[0])}return y(e[t])},set:function(e,t,n){return e[t]=n,!0},has:function(e,t){return e instanceof IDBTransaction&&("done"===t||"store"===t)||t in e}};function v(e){m=e(m)}function g(e){return e!==IDBDatabase.prototype.transaction||"objectStoreNames"in IDBTransaction.prototype?u().includes(e)?function(){for(var t=arguments.length,n=new Array(t),r=0;r<t;r++)n[r]=arguments[r];return e.apply(b(this),n),y(s.get(this))}:function(){for(var t=arguments.length,n=new Array(t),r=0;r<t;r++)n[r]=arguments[r];return y(e.apply(b(this),n))}:function(t){for(var n=arguments.length,r=new Array(n>1?n-1:0),a=1;a<n;a++)r[a-1]=arguments[a];var i=e.call.apply(e,[b(this),t].concat(r));return l.set(i,t.sort?t.sort():[t]),y(i)}}function _(e){return"function"===typeof e?g(e):(e instanceof IDBTransaction&&p(e),i(e,o())?new Proxy(e,m):e)}function y(e){if(e instanceof IDBRequest)return h(e);if(d.has(e))return d.get(e);var t=_(e);return t!==e&&(d.set(e,t),f.set(t,e)),t}var b=function(e){return f.get(e)};t.u=b},1148:function(e,t,n){"use strict";var r=n("a691"),a=n("1d80");e.exports="".repeat||function(e){var t=String(a(this)),n="",i=r(e);if(i<0||i==1/0)throw RangeError("Wrong number of repetitions");for(;i>0;(i>>>=1)&&(t+=t))1&i&&(n+=t);return n}},1181:function(e,t){},1612:function(e,t,n){"use strict";n("51cf")},"1c3c":function(e,t,n){(function(e){n("99af"),n("4de4"),n("caad"),n("c975"),n("baa5"),n("4e82"),n("6c57"),n("4d63"),n("ac1f"),n("25f0"),n("8a79"),n("466d"),n("5319"),n("1276"),function(){var t="function"==typeof Object.defineProperties?Object.defineProperty:function(e,t,n){return e==Array.prototype||e==Object.prototype||(e[t]=n.value),e},n=function(t){t=["object"==typeof globalThis&&globalThis,t,"object"==typeof window&&window,"object"==typeof self&&self,"object"==typeof e&&e];for(var n=0;n<t.length;++n){var r=t[n];if(r&&r.Math==Math)return r}throw Error("Cannot find global object")},r=n(this),a=function(e,n){if(n)e:{var a=r;e=e.split(".");for(var i=0;i<e.length-1;i++){var o=e[i];if(!(o in a))break e;a=a[o]}e=e[e.length-1],i=a[e],n=n(i),n!=i&&null!=n&&t(a,e,{configurable:!0,writable:!0,value:n})}},i=function(e,t,n){if(null==e)throw new TypeError("The 'this' value for String.prototype."+n+" must not be null or undefined");if(t instanceof RegExp)throw new TypeError("First argument to String.prototype."+n+" must not be a regular expression");return e+""};a("String.prototype.endsWith",(function(e){return e||function(e,t){var n=i(this,e,"endsWith");e+="",void 0===t&&(t=n.length),t=Math.max(0,Math.min(0|t,n.length));for(var r=e.length;0<r&&0<t;)if(n[--t]!=e[--r])return!1;return 0>=r}})),a("Object.is",(function(e){return e||function(e,t){return e===t?0!==e||1/e===1/t:e!==e&&t!==t}})),a("Array.prototype.includes",(function(e){return e||function(e,t){var n=this;n instanceof String&&(n=String(n));var r=n.length;for(t=t||0,0>t&&(t=Math.max(t+r,0));t<r;t++){var a=n[t];if(a===e||Object.is(a,e))return!0}return!1}})),a("String.prototype.includes",(function(e){return e||function(e,t){return-1!==i(this,e,"includes").indexOf(e,t||0)}})),window.gapi=window.gapi||{},window.gapi.l=(new Date).getTime();var o=this||self,u="closure_uid_"+(1e9*Math.random()>>>0),s=0,c=function(e){return e},l=window,d=document,f=l.location,h=function(){},p=/\[native code\]/,m=function(e,t,n){return e[t]=e[t]||n},v=function(e){e=e.sort();for(var t=[],n=void 0,r=0;r<e.length;r++){var a=e[r];a!=n&&t.push(a),n=a}return t},g=function(){var e;if((e=Object.create)&&p.test(e))e=e(null);else for(var t in e={},e)e[t]=void 0;return e},_=m(l,"gapi",{}),y={};y=m(l,"___jsl",g()),m(y,"I",0),m(y,"hel",10);var b=function(){var e=f.href;if(y.dpo)var t=y.h;else{t=y.h;var n=RegExp("([#].*&|[#])jsh=([^&#]*)","g"),r=RegExp("([?#].*&|[?#])jsh=([^&#]*)","g");if(e=e&&(n.exec(e)||r.exec(e)))try{t=decodeURIComponent(e[2])}catch(a){}}return t},w=function(e){var t=m(y,"PQ",[]);y.PQ=[];var n=t.length;if(0===n)e();else for(var r=0,a=function(){++r===n&&e()},i=0;i<n;i++)t[i](a)},k=function(e){return m(m(y,"H",g()),e,g())},I=m(y,"perf",g());m(I,"g",g());var x=m(I,"i",g());m(I,"r",[]),g(),g();var R=function(e,t,n){t&&0<t.length&&(t=A(t),n&&0<n.length&&(t+="___"+A(n)),28<t.length&&(t=t.substr(0,28)+(t.length-28)),n=t,t=m(x,"_p",g()),m(t,n,g())[e]=(new Date).getTime(),t=I.r,"function"===typeof t?t(e,"_p",n):t.push([e,"_p",n]))},A=function(e){return e.join("__").replace(/\./g,"_").replace(/\-/g,"_").replace(/,/g,"_")},E=g(),T=[],S=function(e){throw Error("Bad hint: "+e)};T.push(["jsl",function(e){for(var t in e)if(Object.prototype.hasOwnProperty.call(e,t)){var n=e[t];"object"==typeof n?y[t]=m(y,t,[]).concat(n):m(y,t,n)}(t=e.u)&&(e=m(y,"us",[]),e.push(t),(t=/^https:(.*)$/.exec(t))&&e.push("http:"+t[1]))}]);var O=/^(\/[a-zA-Z0-9_\-]+)+$/,P=[/\/amp\//,/\/amp$/,/^\/amp$/],C=/^[a-zA-Z0-9\-_\.,!]+$/,N=/^gapi\.loaded_[0-9]+$/,D=/^[a-zA-Z0-9,._-]+$/,M=function(e,t,n,r,a){var i=e.split(";"),o=i.shift(),c=E[o],l=null;c?l=c(i,t,n,r):S("no hint processor for: "+o),l||S("failed to generate load url"),t=l,n=t.match(z),(r=t.match(V))&&1===r.length&&B.test(t)&&n&&1===n.length||S("failed sanity: "+e);try{if(e="?",a&&0<a.length){for(n=t=0,r={};n<a.length;){var d=a[n++];i=void 0,o=typeof d,i="object"==o&&null!=d||"function"==o?"o"+(Object.prototype.hasOwnProperty.call(d,u)&&d[u]||(d[u]=++s)):(typeof d).charAt(0)+d,Object.prototype.hasOwnProperty.call(r,i)||(r[i]=!0,a[t++]=d)}a.length=t,l=l+"?le="+a.join(","),e="&"}if(y.rol){var f=y.ol;f&&f.length&&(l=""+l+e+"ol="+f.length)}}catch(h){}return l},L=function(e,t,n,r){e=U(e),N.test(n)||S("invalid_callback"),t=j(t),r=r&&r.length?j(r):null;var a=function(e){return encodeURIComponent(e).replace(/%2C/g,",")};return[encodeURIComponent(e.pathPrefix).replace(/%2C/g,",").replace(/%2F/g,"/"),"/k=",a(e.version),"/m=",a(t),r?"/exm="+a(r):"","/rt=j/sv=1/d=1/ed=1",e.g?"/am="+a(e.g):"",e.i?"/rs="+a(e.i):"",e.j?"/t="+a(e.j):"","/cb=",a(n)].join("")},U=function(e){"/"!==e.charAt(0)&&S("relative path");for(var t=e.substring(1).split("/"),n=[];t.length;){if(e=t.shift(),e.length&&0!=e.indexOf(".")){if(0<e.indexOf("=")){t.unshift(e);break}}else S("empty/relative directory");n.push(e)}e={};for(var r=0,a=t.length;r<a;++r){var i=t[r].split("="),o=decodeURIComponent(i[0]),u=decodeURIComponent(i[1]);2==i.length&&o&&u&&(e[o]=e[o]||u)}for(t="/"+n.join("/"),O.test(t)||S("invalid_prefix"),n=0,r=P.length;n<r;++n)P[n].test(t)&&S("invalid_prefix");return n=F(e,"k",!0),r=F(e,"am"),a=F(e,"rs"),e=F(e,"t"),{pathPrefix:t,version:n,g:r,i:a,j:e}},j=function(e){for(var t=[],n=0,r=e.length;n<r;++n){var a=e[n].replace(/\./g,"_").replace(/-/g,"_");D.test(a)&&t.push(a)}return t.join(",")},F=function(e,t,n){if(e=e[t],!e&&n&&S("missing: "+t),e){if(C.test(e))return e;S("invalid: "+t)}return null},B=/^https?:\/\/[a-z0-9_.-]+\.google(rs)?\.com(:\d+)?\/[a-zA-Z0-9_.,!=\-\/]+$/,V=/\/cb=/g,z=/\/\//g;E.m=function(e,t,n,r){return(e=e[0])||S("missing_hint"),"https://apis.google.com"+L(e,t,n,r)};var $,W=decodeURI("%73cript"),H=/^[-+_0-9\/A-Za-z]+={0,2}$/,G=function(e,t){for(var n=[],r=0;r<e.length;++r){var a,i=e[r];if(a=i){e:{for(a=0;a<t.length;a++)if(t[a]===i)break e;a=-1}a=0>a}a&&n.push(i)}return n},q=function(){var e=y.nonce;return void 0!==e?e&&e===String(e)&&e.match(H)?e:y.nonce=null:d.querySelector&&(e=d.querySelector("script[nonce]"))?(e=e.nonce||e.getAttribute("nonce")||"",e&&e===String(e)&&e.match(H)?y.nonce=e:y.nonce=null):null},K=function(e){if("loading"!=d.readyState)J(e);else{var t=q(),n="";null!==t&&(n=' nonce="'+t+'"'),e="<"+W+' src="'+encodeURI(e)+'"'+n+"></"+W+">",d.write(te?te.createHTML(e):e)}},J=function(e){var t=d.createElement(W);t.setAttribute("src",te?te.createScriptURL(e):e),e=q(),null!==e&&t.setAttribute("nonce",e),t.async="true",(e=d.getElementsByTagName(W)[0])?e.parentNode.insertBefore(t,e):(d.head||d.body||d.documentElement).appendChild(t)},Y=function(e,t,n){ne((function(){var n=t===b()?m(_,"_",g()):g();n=m(k(t),"_",n),e(n)}),n)},X=function(e,t){var n=t||{};"function"==typeof t&&(n={},n.callback=t);var r=(t=n)&&t._c;if(r)for(var a=0;a<T.length;a++){var i=T[a][0],o=T[a][1];o&&Object.prototype.hasOwnProperty.call(r,i)&&o(r[i],e,t)}if(t=[],e?t=e.split(":"):n.features&&(t=n.features),!(e=n.h)&&(e=b(),!e))throw Error("Bad hint: !hint");Z(t||[],n,e)},Z=function(e,t,n){e=v(e)||[];var r=t.callback,a=t.config,i=t.timeout,o=t.ontimeout,u=t.onerror,s=void 0;"function"==typeof u&&(s=u);var c=null,d=!1;if(i&&!o||!i&&o)throw"Timeout requires both the timeout parameter and ontimeout parameter to be set";u=m(k(n),"r",[]).sort();var f=m(k(n),"L",[]).sort(),p=y.le,g=[].concat(u),b=function(e,t){if(d)return 0;l.clearTimeout(c),f.push.apply(f,I);var r=((_||{}).config||{}).update;if(r?r(a):a&&m(y,"cu",[]).push(a),t){R("me0",e,g);try{Y(t,n,s)}finally{R("me1",e,g)}}return 1};0<i&&(c=l.setTimeout((function(){d=!0,o()}),i));var I=G(e,f);if(I.length){I=G(e,u);var x=m(y,"CP",[]),A=x.length;if(x[A]=function(e){if(!e)return 0;R("ml1",I,g);var t=function(t){x[A]=null,b(I,e)&&w((function(){r&&r(),t()}))},n=function(){var e=x[A+1];e&&e()};0<A&&x[A-1]?x[A]=function(){t(n)}:t(n)},I.length){var E="loaded_"+y.I++;_[E]=function(e){x[A](e),_[E]=null},e=M(n,I,"gapi."+E,u,p),u.push.apply(u,I),R("ml0",I,g),t.sync||l.___gapisync?K(e):J(e)}else x[A](h)}else b(I)&&r&&r()},Q=null,ee=o.trustedTypes;if(ee&&ee.createPolicy)try{Q=ee.createPolicy("gapi#gapi",{createHTML:c,createScript:c,createScriptURL:c})}catch(ae){o.console&&o.console.error(ae.message)}$=Q;var te=$,ne=function(e,t){if(y.hee&&0<y.hel)try{return e()}catch(n){t&&t(n),y.hel--,X("debug_error",(function(){try{window.___jsl.hefn(n)}catch(e){throw n}}))}else try{return e()}catch(n){throw t&&t(n),n}},re=_.load;re&&m(y,"ol",[]).push(re),_.load=function(e,t){return ne((function(){return X(e,t)}))},T.unshift(["url",function(e,t,n){!e||t&&""!==t||!e.endsWith(".js")||(e=e.substring(0,e.length-3),t=e.lastIndexOf("/")+1,t>=e.length||(e=e.substr(t).split(":").filter((function(e){return!["api","platform"].includes(e)})),n.features=e))}]),window.gapi.load("",{callback:window["gapi_onload"],_c:{url:"https://apis.google.com/js/api:client.js",jsl:{ci:{"oauth-flow":{authUrl:"https://accounts.google.com/o/oauth2/auth",proxyUrl:"https://accounts.google.com/o/oauth2/postmessageRelay",disableOpt:!0,idpIframeUrl:"https://accounts.google.com/o/oauth2/iframe",usegapi:!1},debug:{reportExceptionRate:1,forceIm:!1,rethrowException:!0,host:"https://apis.google.com"},enableMultilogin:!0,"googleapis.config":{auth:{useFirstPartyAuthV2:!0},root:"https://content.googleapis.com","root-1p":"https://clients6.google.com"},inline:{css:1},disableRealtimeCallback:!1,drive_share:{skipInitCommand:!0},csi:{rate:.01},client:{cors:!1},signInDeprecation:{rate:0},include_granted_scopes:!0,llang:"zh",iframes:{youtube:{params:{location:["search","hash"]},url:":socialhost:/:session_prefix:_/widget/render/youtube?usegapi=1",methods:["scroll","openwindow"]},ytsubscribe:{url:"https://www.youtube.com/subscribe_embed?usegapi=1"},plus_circle:{params:{url:""},url:":socialhost:/:session_prefix::se:_/widget/plus/circle?usegapi=1"},plus_share:{params:{url:""},url:":socialhost:/:session_prefix::se:_/+1/sharebutton?plusShare=true&usegapi=1"},rbr_s:{params:{url:""},url:":socialhost:/:session_prefix::se:_/widget/render/recobarsimplescroller"},":source:":"3p",playemm:{url:"https://play.google.com/work/embedded/search?usegapi=1&usegapi=1"},savetoandroidpay:{url:"https://pay.google.com/gp/v/widget/save"},blogger:{params:{location:["search","hash"]},url:":socialhost:/:session_prefix:_/widget/render/blogger?usegapi=1",methods:["scroll","openwindow"]},evwidget:{params:{url:""},url:":socialhost:/:session_prefix:_/events/widget?usegapi=1"},partnersbadge:{url:"https://www.gstatic.com/partners/badge/templates/badge.html?usegapi=1"},dataconnector:{url:"https://dataconnector.corp.google.com/:session_prefix:ui/widgetview?usegapi=1"},surveyoptin:{url:"https://www.google.com/shopping/customerreviews/optin?usegapi=1"},":socialhost:":"https://apis.google.com",shortlists:{url:""},hangout:{url:"https://talkgadget.google.com/:session_prefix:talkgadget/_/widget"},plus_followers:{params:{url:""},url:":socialhost:/_/im/_/widget/render/plus/followers?usegapi=1"},post:{params:{url:""},url:":socialhost:/:session_prefix::im_prefix:_/widget/render/post?usegapi=1"},signin:{params:{url:""},url:":socialhost:/:session_prefix:_/widget/render/signin?usegapi=1",methods:["onauth"]},rbr_i:{params:{url:""},url:":socialhost:/:session_prefix::se:_/widget/render/recobarinvitation"},share:{url:":socialhost:/:session_prefix::im_prefix:_/widget/render/share?usegapi=1"},plusone:{params:{count:"",size:"",url:""},url:":socialhost:/:session_prefix::se:_/+1/fastbutton?usegapi=1"},comments:{params:{location:["search","hash"]},url:":socialhost:/:session_prefix:_/widget/render/comments?usegapi=1",methods:["scroll","openwindow"]},":im_socialhost:":"https://plus.googleapis.com",backdrop:{url:"https://clients3.google.com/cast/chromecast/home/widget/backdrop?usegapi=1"},visibility:{params:{url:""},url:":socialhost:/:session_prefix:_/widget/render/visibility?usegapi=1"},autocomplete:{params:{url:""},url:":socialhost:/:session_prefix:_/widget/render/autocomplete"},":signuphost:":"https://plus.google.com",ratingbadge:{url:"https://www.google.com/shopping/customerreviews/badge?usegapi=1"},appcirclepicker:{url:":socialhost:/:session_prefix:_/widget/render/appcirclepicker"},follow:{url:":socialhost:/:session_prefix:_/widget/render/follow?usegapi=1"},community:{url:":ctx_socialhost:/:session_prefix::im_prefix:_/widget/render/community?usegapi=1"},sharetoclassroom:{url:"https://classroom.google.com/sharewidget?usegapi=1"},ytshare:{params:{url:""},url:":socialhost:/:session_prefix:_/widget/render/ytshare?usegapi=1"},plus:{url:":socialhost:/:session_prefix:_/widget/render/badge?usegapi=1"},family_creation:{params:{url:""},url:"https://families.google.com/webcreation?usegapi=1&usegapi=1"},commentcount:{url:":socialhost:/:session_prefix:_/widget/render/commentcount?usegapi=1"},configurator:{url:":socialhost:/:session_prefix:_/plusbuttonconfigurator?usegapi=1"},zoomableimage:{url:"https://ssl.gstatic.com/microscope/embed/"},appfinder:{url:"https://workspace.google.com/:session_prefix:marketplace/appfinder?usegapi=1"},savetowallet:{url:"https://pay.google.com/gp/v/widget/save"},person:{url:":socialhost:/:session_prefix:_/widget/render/person?usegapi=1"},savetodrive:{url:"https://drive.google.com/savetodrivebutton?usegapi=1",methods:["save"]},page:{url:":socialhost:/:session_prefix:_/widget/render/page?usegapi=1"},card:{url:":socialhost:/:session_prefix:_/hovercard/card"}}},h:"m;/_/scs/abc-static/_/js/k=gapi.lb.zh_CN.Fe5obHpoSO8.O/d=1/rs=AHpOoo-Q-cTnWQZCI1tAvYQbBpnFuBZc5w/m=__features__",u:"https://apis.google.com/js/api:client.js",hee:!0,dpo:!1,le:["scs"]},platform:"backdrop blogger comments commentcount community donation family_creation follow hangout health page partnersbadge person playemm playreview plus plusone post ratingbadge savetoandroidpay savetodrive savetowallet sharetoclassroom shortlists signin2 surveyoptin visibility youtube ytsubscribe zoomableimage".split(" "),annotation:["interactivepost","recobar","signin2","autocomplete","profile"]}})}.call(this)}).call(this,n("c8ba"))},"22f6":function(e,t,n){"use strict";(function(e){var r=n("4ea4");n("99af"),n("4de4"),n("7db0"),n("4160"),n("a630"),n("caad"),n("c975"),n("d81d"),n("13d5"),n("26e9"),n("fb6a"),n("45fc"),n("4e82"),n("f4b3"),n("4ec9"),n("a9e3"),n("4fad"),n("dca8"),n("b64b"),n("131a"),n("d3b7"),n("4d63"),n("ac1f"),n("25f0"),n("6062"),n("2532"),n("3ca3"),n("466d"),n("5319"),n("1276"),n("2ca0"),n("10d1"),n("159b"),n("ddb0"),n("2b3d"),n("bf19"),Object.defineProperty(t,"__esModule",{value:!0}),t.$=Wn,t.E=H,t.G=dt,t.X=wn,t.Y=Ln,t.Z=jn,t._=Bn,t.a0=Jn,t.a1=Xn,t.a2=Qn,t.a3=tr,t.a4=rr,t.a5=ir,t.a6=ur,t.a7=sr,t.a8=lr,t.a9=dr,t.aB=no,t.aC=zi,t.aD=Vi,t.aE=ct,t.aH=ot,t.aI=fa,t.aa=mr,t.ab=gr,t.ac=yr,t.ae=rn,t.af=Ir,t.ag=Rr,t.ah=Ar,t.ai=be,t.aj=we,t.ak=An,t.al=Lr,t.am=Ne,t.an=Kr,t.ao=ea,t.ap=tt,t.aq=z,t.ar=et,t.as=Xe,t.at=M,t.au=zo,t.av=fo,t.aw=L,t.ax=B,t.ay=W,t.az=We,t.c=Ei,t.d=Pi,t.e=Si,t.f=Hi,t.g=Xi,t.h=Ki,t.j=eo,t.l=li,t.n=tu,t.p=Ur,t.q=jr,t.r=fi,t.s=si,t.t=Fr,t.u=vi,t.v=Br,t.w=Vr,t.x=zr,t.y=$r,t.z=Wr,t.o=t.m=t.k=t.i=t.b=t.ad=t.aL=t.aK=t.aJ=t.aG=t.aF=t.aA=t.a=t.W=t.V=t.U=t.T=t.S=t.R=t.Q=t.P=t.O=t.N=t.M=t.L=t.K=t.J=t.I=t.H=t.F=t.D=t.C=t.B=t.A=void 0;var a=r(n("45eb")),i=r(n("7e84")),o=r(n("257e")),u=r(n("262e")),s=r(n("2caf")),c=r(n("b85c"));n("96cf");var l,d=r(n("3835")),f=r(n("1da1")),h=r(n("d4ec")),p=r(n("bee2")),m=r(n("2909")),v=r(n("ade3")),g=n("0ab9"),_=n("4980"),y=n("9ab4"),b=n("7646"),w=n("ebd1"),k={PHONE:"phone"};t.F=k;var I={FACEBOOK:"facebook.com",GITHUB:"github.com",GOOGLE:"google.com",PASSWORD:"password",PHONE:"phone",TWITTER:"twitter.com"};t.o=I;var x={EMAIL_LINK:"emailLink",EMAIL_PASSWORD:"password",FACEBOOK:"facebook.com",GITHUB:"github.com",GOOGLE:"google.com",PHONE:"phone",TWITTER:"twitter.com"};t.S=x;var R={LINK:"link",REAUTHENTICATE:"reauthenticate",SIGN_IN:"signIn"};t.O=R;var A={EMAIL_SIGNIN:"EMAIL_SIGNIN",PASSWORD_RESET:"PASSWORD_RESET",RECOVER_EMAIL:"RECOVER_EMAIL",REVERT_SECOND_FACTOR_ADDITION:"REVERT_SECOND_FACTOR_ADDITION",VERIFY_AND_CHANGE_EMAIL:"VERIFY_AND_CHANGE_EMAIL",VERIFY_EMAIL:"VERIFY_EMAIL"};
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function E(){var e;return e={},(0,v.default)(e,"admin-restricted-operation","This operation is restricted to administrators only."),(0,v.default)(e,"argument-error",""),(0,v.default)(e,"app-not-authorized","This app, identified by the domain where it's hosted, is not authorized to use Firebase Authentication with the provided API key. Review your key configuration in the Google API console."),(0,v.default)(e,"app-not-installed","The requested mobile application corresponding to the identifier (Android package name or iOS bundle ID) provided is not installed on this device."),(0,v.default)(e,"captcha-check-failed","The reCAPTCHA response token provided is either invalid, expired, already used or the domain associated with it does not match the list of whitelisted domains."),(0,v.default)(e,"code-expired","The SMS code has expired. Please re-send the verification code to try again."),(0,v.default)(e,"cordova-not-ready","Cordova framework is not ready."),(0,v.default)(e,"cors-unsupported","This browser is not supported."),(0,v.default)(e,"credential-already-in-use","This credential is already associated with a different user account."),(0,v.default)(e,"custom-token-mismatch","The custom token corresponds to a different audience."),(0,v.default)(e,"requires-recent-login","This operation is sensitive and requires recent authentication. Log in again before retrying this request."),(0,v.default)(e,"dependent-sdk-initialized-before-auth","Another Firebase SDK was initialized and is trying to use Auth before Auth is initialized. Please be sure to call `initializeAuth` or `getAuth` before starting any other Firebase SDK."),(0,v.default)(e,"dynamic-link-not-activated","Please activate Dynamic Links in the Firebase Console and agree to the terms and conditions."),(0,v.default)(e,"email-change-needs-verification","Multi-factor users must always have a verified email."),(0,v.default)(e,"email-already-in-use","The email address is already in use by another account."),(0,v.default)(e,"emulator-config-failed",'Auth instance has already been used to make a network call. Auth can no longer be configured to use the emulator. Try calling "connectAuthEmulator()" sooner.'),(0,v.default)(e,"expired-action-code","The action code has expired."),(0,v.default)(e,"cancelled-popup-request","This operation has been cancelled due to another conflicting popup being opened."),(0,v.default)(e,"internal-error","An internal AuthError has occurred."),(0,v.default)(e,"invalid-app-credential","The phone verification request contains an invalid application verifier. The reCAPTCHA token response is either invalid or expired."),(0,v.default)(e,"invalid-app-id","The mobile app identifier is not registed for the current project."),(0,v.default)(e,"invalid-user-token","This user's credential isn't valid for this project. This can happen if the user's token has been tampered with, or if the user isn't for the project associated with this API key."),(0,v.default)(e,"invalid-auth-event","An internal AuthError has occurred."),(0,v.default)(e,"invalid-verification-code","The SMS verification code used to create the phone auth credential is invalid. Please resend the verification code sms and be sure to use the verification code provided by the user."),(0,v.default)(e,"invalid-continue-uri","The continue URL provided in the request is invalid."),(0,v.default)(e,"invalid-cordova-configuration","The following Cordova plugins must be installed to enable OAuth sign-in: cordova-plugin-buildinfo, cordova-universal-links-plugin, cordova-plugin-browsertab, cordova-plugin-inappbrowser and cordova-plugin-customurlscheme."),(0,v.default)(e,"invalid-custom-token","The custom token format is incorrect. Please check the documentation."),(0,v.default)(e,"invalid-dynamic-link-domain","The provided dynamic link domain is not configured or authorized for the current project."),(0,v.default)(e,"invalid-email","The email address is badly formatted."),(0,v.default)(e,"invalid-emulator-scheme","Emulator URL must start with a valid scheme (http:// or https://)."),(0,v.default)(e,"invalid-api-key","Your API key is invalid, please check you have copied it correctly."),(0,v.default)(e,"invalid-cert-hash","The SHA-1 certificate hash provided is invalid."),(0,v.default)(e,"invalid-credential","The supplied auth credential is malformed or has expired."),(0,v.default)(e,"invalid-message-payload","The email template corresponding to this action contains invalid characters in its message. Please fix by going to the Auth email templates section in the Firebase Console."),(0,v.default)(e,"invalid-multi-factor-session","The request does not contain a valid proof of first factor successful sign-in."),(0,v.default)(e,"invalid-oauth-provider","EmailAuthProvider is not supported for this operation. This operation only supports OAuth providers."),(0,v.default)(e,"invalid-oauth-client-id","The OAuth client ID provided is either invalid or does not match the specified API key."),(0,v.default)(e,"unauthorized-domain","This domain is not authorized for OAuth operations for your Firebase project. Edit the list of authorized domains from the Firebase console."),(0,v.default)(e,"invalid-action-code","The action code is invalid. This can happen if the code is malformed, expired, or has already been used."),(0,v.default)(e,"wrong-password","The password is invalid or the user does not have a password."),(0,v.default)(e,"invalid-persistence-type","The specified persistence type is invalid. It can only be local, session or none."),(0,v.default)(e,"invalid-phone-number","The format of the phone number provided is incorrect. Please enter the phone number in a format that can be parsed into E.164 format. E.164 phone numbers are written in the format [+][country code][subscriber number including area code]."),(0,v.default)(e,"invalid-provider-id","The specified provider ID is invalid."),(0,v.default)(e,"invalid-recipient-email","The email corresponding to this action failed to send as the provided recipient email address is invalid."),(0,v.default)(e,"invalid-sender","The email template corresponding to this action contains an invalid sender email or name. Please fix by going to the Auth email templates section in the Firebase Console."),(0,v.default)(e,"invalid-verification-id","The verification ID used to create the phone auth credential is invalid."),(0,v.default)(e,"invalid-tenant-id","The Auth instance's tenant ID is invalid."),(0,v.default)(e,"login-blocked","Login blocked by user-provided method: {$originalMessage}"),(0,v.default)(e,"missing-android-pkg-name","An Android Package Name must be provided if the Android App is required to be installed."),(0,v.default)(e,"auth-domain-config-required","Be sure to include authDomain when calling firebase.initializeApp(), by following the instructions in the Firebase console."),(0,v.default)(e,"missing-app-credential","The phone verification request is missing an application verifier assertion. A reCAPTCHA response token needs to be provided."),(0,v.default)(e,"missing-verification-code","The phone auth credential was created with an empty SMS verification code."),(0,v.default)(e,"missing-continue-uri","A continue URL must be provided in the request."),(0,v.default)(e,"missing-iframe-start","An internal AuthError has occurred."),(0,v.default)(e,"missing-ios-bundle-id","An iOS Bundle ID must be provided if an App Store ID is provided."),(0,v.default)(e,"missing-or-invalid-nonce","The request does not contain a valid nonce. This can occur if the SHA-256 hash of the provided raw nonce does not match the hashed nonce in the ID token payload."),(0,v.default)(e,"missing-multi-factor-info","No second factor identifier is provided."),(0,v.default)(e,"missing-multi-factor-session","The request is missing proof of first factor successful sign-in."),(0,v.default)(e,"missing-phone-number","To send verification codes, provide a phone number for the recipient."),(0,v.default)(e,"missing-verification-id","The phone auth credential was created with an empty verification ID."),(0,v.default)(e,"app-deleted","This instance of FirebaseApp has been deleted."),(0,v.default)(e,"multi-factor-info-not-found","The user does not have a second factor matching the identifier provided."),(0,v.default)(e,"multi-factor-auth-required","Proof of ownership of a second factor is required to complete sign-in."),(0,v.default)(e,"account-exists-with-different-credential","An account already exists with the same email address but different sign-in credentials. Sign in using a provider associated with this email address."),(0,v.default)(e,"network-request-failed","A network AuthError (such as timeout, interrupted connection or unreachable host) has occurred."),(0,v.default)(e,"no-auth-event","An internal AuthError has occurred."),(0,v.default)(e,"no-such-provider","User was not linked to an account with the given provider."),(0,v.default)(e,"null-user","A null user object was provided as the argument for an operation which requires a non-null user object."),(0,v.default)(e,"operation-not-allowed","The given sign-in provider is disabled for this Firebase project. Enable it in the Firebase console, under the sign-in method tab of the Auth section."),(0,v.default)(e,"operation-not-supported-in-this-environment",'This operation is not supported in the environment this application is running on. "location.protocol" must be http, https or chrome-extension and web storage must be enabled.'),(0,v.default)(e,"popup-blocked","Unable to establish a connection with the popup. It may have been blocked by the browser."),(0,v.default)(e,"popup-closed-by-user","The popup has been closed by the user before finalizing the operation."),(0,v.default)(e,"provider-already-linked","User can only be linked to one identity for the given provider."),(0,v.default)(e,"quota-exceeded","The project's quota for this operation has been exceeded."),(0,v.default)(e,"redirect-cancelled-by-user","The redirect operation has been cancelled by the user before finalizing."),(0,v.default)(e,"redirect-operation-pending","A redirect sign-in operation is already pending."),(0,v.default)(e,"rejected-credential","The request contains malformed or mismatching credentials."),(0,v.default)(e,"second-factor-already-in-use","The second factor is already enrolled on this account."),(0,v.default)(e,"maximum-second-factor-count-exceeded","The maximum allowed number of second factors on a user has been exceeded."),(0,v.default)(e,"tenant-id-mismatch","The provided tenant ID does not match the Auth instance's tenant ID"),(0,v.default)(e,"timeout","The operation has timed out."),(0,v.default)(e,"user-token-expired","The user's credential is no longer valid. The user must sign in again."),(0,v.default)(e,"too-many-requests","We have blocked all requests from this device due to unusual activity. Try again later."),(0,v.default)(e,"unauthorized-continue-uri","The domain of the continue URL is not whitelisted.  Please whitelist the domain in the Firebase console."),(0,v.default)(e,"unsupported-first-factor","Enrolling a second factor or signing in with a multi-factor account requires sign-in with a supported first factor."),(0,v.default)(e,"unsupported-persistence-type","The current environment does not support the specified persistence type."),(0,v.default)(e,"unsupported-tenant-operation","This operation is not supported in a multi-tenant context."),(0,v.default)(e,"unverified-email","The operation requires a verified email."),(0,v.default)(e,"user-cancelled","The user did not grant your application the permissions it requested."),(0,v.default)(e,"user-not-found","There is no user record corresponding to this identifier. The user may have been deleted."),(0,v.default)(e,"user-disabled","The user account has been disabled by an administrator."),(0,v.default)(e,"user-mismatch","The supplied credentials do not correspond to the previously signed in user."),(0,v.default)(e,"user-signed-out",""),(0,v.default)(e,"weak-password","The password must be 6 characters long or more."),(0,v.default)(e,"web-storage-unsupported","This browser is not supported or 3rd party cookies and data may be disabled."),(0,v.default)(e,"already-initialized","initializeAuth() has already been called with different options. To avoid this error, call initializeAuth() with the same options as when it was originally called, or call getAuth() to return the already initialized instance."),e}function T(){return(0,v.default)({},"dependent-sdk-initialized-before-auth","Another Firebase SDK was initialized and is trying to use Auth before Auth is initialized. Please be sure to call `initializeAuth` or `getAuth` before starting any other Firebase SDK.")}t.A=A;var S=E;t.B=S;var O=T;t.C=O;var P=new g.ErrorFactory("auth","Firebase",T()),C={ADMIN_ONLY_OPERATION:"auth/admin-restricted-operation",ARGUMENT_ERROR:"auth/argument-error",APP_NOT_AUTHORIZED:"auth/app-not-authorized",APP_NOT_INSTALLED:"auth/app-not-installed",CAPTCHA_CHECK_FAILED:"auth/captcha-check-failed",CODE_EXPIRED:"auth/code-expired",CORDOVA_NOT_READY:"auth/cordova-not-ready",CORS_UNSUPPORTED:"auth/cors-unsupported",CREDENTIAL_ALREADY_IN_USE:"auth/credential-already-in-use",CREDENTIAL_MISMATCH:"auth/custom-token-mismatch",CREDENTIAL_TOO_OLD_LOGIN_AGAIN:"auth/requires-recent-login",DEPENDENT_SDK_INIT_BEFORE_AUTH:"auth/dependent-sdk-initialized-before-auth",DYNAMIC_LINK_NOT_ACTIVATED:"auth/dynamic-link-not-activated",EMAIL_CHANGE_NEEDS_VERIFICATION:"auth/email-change-needs-verification",EMAIL_EXISTS:"auth/email-already-in-use",EMULATOR_CONFIG_FAILED:"auth/emulator-config-failed",EXPIRED_OOB_CODE:"auth/expired-action-code",EXPIRED_POPUP_REQUEST:"auth/cancelled-popup-request",INTERNAL_ERROR:"auth/internal-error",INVALID_API_KEY:"auth/invalid-api-key",INVALID_APP_CREDENTIAL:"auth/invalid-app-credential",INVALID_APP_ID:"auth/invalid-app-id",INVALID_AUTH:"auth/invalid-user-token",INVALID_AUTH_EVENT:"auth/invalid-auth-event",INVALID_CERT_HASH:"auth/invalid-cert-hash",INVALID_CODE:"auth/invalid-verification-code",INVALID_CONTINUE_URI:"auth/invalid-continue-uri",INVALID_CORDOVA_CONFIGURATION:"auth/invalid-cordova-configuration",INVALID_CUSTOM_TOKEN:"auth/invalid-custom-token",INVALID_DYNAMIC_LINK_DOMAIN:"auth/invalid-dynamic-link-domain",INVALID_EMAIL:"auth/invalid-email",INVALID_EMULATOR_SCHEME:"auth/invalid-emulator-scheme",INVALID_IDP_RESPONSE:"auth/invalid-credential",INVALID_MESSAGE_PAYLOAD:"auth/invalid-message-payload",INVALID_MFA_SESSION:"auth/invalid-multi-factor-session",INVALID_OAUTH_CLIENT_ID:"auth/invalid-oauth-client-id",INVALID_OAUTH_PROVIDER:"auth/invalid-oauth-provider",INVALID_OOB_CODE:"auth/invalid-action-code",INVALID_ORIGIN:"auth/unauthorized-domain",INVALID_PASSWORD:"auth/wrong-password",INVALID_PERSISTENCE:"auth/invalid-persistence-type",INVALID_PHONE_NUMBER:"auth/invalid-phone-number",INVALID_PROVIDER_ID:"auth/invalid-provider-id",INVALID_RECIPIENT_EMAIL:"auth/invalid-recipient-email",INVALID_SENDER:"auth/invalid-sender",INVALID_SESSION_INFO:"auth/invalid-verification-id",INVALID_TENANT_ID:"auth/invalid-tenant-id",MFA_INFO_NOT_FOUND:"auth/multi-factor-info-not-found",MFA_REQUIRED:"auth/multi-factor-auth-required",MISSING_ANDROID_PACKAGE_NAME:"auth/missing-android-pkg-name",MISSING_APP_CREDENTIAL:"auth/missing-app-credential",MISSING_AUTH_DOMAIN:"auth/auth-domain-config-required",MISSING_CODE:"auth/missing-verification-code",MISSING_CONTINUE_URI:"auth/missing-continue-uri",MISSING_IFRAME_START:"auth/missing-iframe-start",MISSING_IOS_BUNDLE_ID:"auth/missing-ios-bundle-id",MISSING_OR_INVALID_NONCE:"auth/missing-or-invalid-nonce",MISSING_MFA_INFO:"auth/missing-multi-factor-info",MISSING_MFA_SESSION:"auth/missing-multi-factor-session",MISSING_PHONE_NUMBER:"auth/missing-phone-number",MISSING_SESSION_INFO:"auth/missing-verification-id",MODULE_DESTROYED:"auth/app-deleted",NEED_CONFIRMATION:"auth/account-exists-with-different-credential",NETWORK_REQUEST_FAILED:"auth/network-request-failed",NULL_USER:"auth/null-user",NO_AUTH_EVENT:"auth/no-auth-event",NO_SUCH_PROVIDER:"auth/no-such-provider",OPERATION_NOT_ALLOWED:"auth/operation-not-allowed",OPERATION_NOT_SUPPORTED:"auth/operation-not-supported-in-this-environment",POPUP_BLOCKED:"auth/popup-blocked",POPUP_CLOSED_BY_USER:"auth/popup-closed-by-user",PROVIDER_ALREADY_LINKED:"auth/provider-already-linked",QUOTA_EXCEEDED:"auth/quota-exceeded",REDIRECT_CANCELLED_BY_USER:"auth/redirect-cancelled-by-user",REDIRECT_OPERATION_PENDING:"auth/redirect-operation-pending",REJECTED_CREDENTIAL:"auth/rejected-credential",SECOND_FACTOR_ALREADY_ENROLLED:"auth/second-factor-already-in-use",SECOND_FACTOR_LIMIT_EXCEEDED:"auth/maximum-second-factor-count-exceeded",TENANT_ID_MISMATCH:"auth/tenant-id-mismatch",TIMEOUT:"auth/timeout",TOKEN_EXPIRED:"auth/user-token-expired",TOO_MANY_ATTEMPTS_TRY_LATER:"auth/too-many-requests",UNAUTHORIZED_DOMAIN:"auth/unauthorized-continue-uri",UNSUPPORTED_FIRST_FACTOR:"auth/unsupported-first-factor",UNSUPPORTED_PERSISTENCE:"auth/unsupported-persistence-type",UNSUPPORTED_TENANT_OPERATION:"auth/unsupported-tenant-operation",UNVERIFIED_EMAIL:"auth/unverified-email",USER_CANCELLED:"auth/user-cancelled",USER_DELETED:"auth/user-not-found",USER_DISABLED:"auth/user-disabled",USER_MISMATCH:"auth/user-mismatch",USER_SIGNED_OUT:"auth/user-signed-out",WEAK_PASSWORD:"auth/weak-password",WEB_STORAGE_UNSUPPORTED:"auth/web-storage-unsupported",ALREADY_INITIALIZED:"auth/already-initialized"};
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
t.D=C;var N=new b.Logger("@firebase/auth");function D(e){if(N.logLevel<=b.LogLevel.ERROR){for(var t=arguments.length,n=new Array(t>1?t-1:0),r=1;r<t;r++)n[r-1]=arguments[r];N.error.apply(N,["Auth (".concat(_.SDK_VERSION,"): ").concat(e)].concat(n))}}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function M(e){for(var t=arguments.length,n=new Array(t>1?t-1:0),r=1;r<t;r++)n[r-1]=arguments[r];throw F.apply(void 0,[e].concat(n))}function L(e){for(var t=arguments.length,n=new Array(t>1?t-1:0),r=1;r<t;r++)n[r-1]=arguments[r];return F.apply(void 0,[e].concat(n))}function U(e,t,n){var r=Object.assign(Object.assign({},O()),(0,v.default)({},t,n)),a=new g.ErrorFactory("auth","Firebase",r);return a.create(t,{appName:e.name})}function j(e,t,n){var r=n;if(!(t instanceof r))throw r.name!==t.constructor.name&&M(e,"argument-error"),U(e,"argument-error","Type of ".concat(t.constructor.name," does not match expected instance.")+"Did you pass a reference from a different Auth SDK?")}function F(e){for(var t=arguments.length,n=new Array(t>1?t-1:0),r=1;r<t;r++)n[r-1]=arguments[r];if("string"!==typeof e){var a,i=n[0],o=(0,m.default)(n.slice(1));return o[0]&&(o[0].appName=e.name),(a=e._errorFactory).create.apply(a,[i].concat((0,m.default)(o)))}return P.create.apply(P,[e].concat(n))}function B(e,t){if(!e){for(var n=arguments.length,r=new Array(n>2?n-2:0),a=2;a<n;a++)r[a-2]=arguments[a];throw F.apply(void 0,[t].concat(r))}}function V(e){var t="INTERNAL ASSERTION FAILED: "+e;throw D(t),new Error(t)}function z(e,t){e||V(t)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var $=new Map;function W(e){z(e instanceof Function,"Expected a class definition");var t=$.get(e);return t?(z(t instanceof e,"Instance stored in cache mismatched with class"),t):(t=new e,$.set(e,t),t)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function H(e,t){var n=(0,_._getProvider)(e,"auth");if(n.isInitialized()){var r=n.getImmediate(),a=n.getOptions();if((0,g.deepEqual)(a,null!==t&&void 0!==t?t:{}))return r;M(r,"already-initialized")}var i=n.initialize({options:t});return i}function G(e,t){var n=(null===t||void 0===t?void 0:t.persistence)||[],r=(Array.isArray(n)?n:[n]).map(W);(null===t||void 0===t?void 0:t.errorMap)&&e._updateErrorMap(t.errorMap),e._initializeWithPersistence(r,null===t||void 0===t?void 0:t.popupRedirectResolver)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function q(){var e;return"undefined"!==typeof self&&(null===(e=self.location)||void 0===e?void 0:e.href)||""}function K(){return"http:"===J()||"https:"===J()}function J(){var e;return"undefined"!==typeof self&&(null===(e=self.location)||void 0===e?void 0:e.protocol)||null}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Y(){return!("undefined"!==typeof navigator&&navigator&&"onLine"in navigator&&"boolean"===typeof navigator.onLine&&(K()||(0,g.isBrowserExtension)()||"connection"in navigator))||navigator.onLine}function X(){if("undefined"===typeof navigator)return null;var e=navigator;return e.languages&&e.languages[0]||e.language||null}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var Z=function(){function e(t,n){(0,h.default)(this,e),this.shortDelay=t,this.longDelay=n,z(n>t,"Short delay should be less than long delay!"),this.isMobile=(0,g.isMobileCordova)()||(0,g.isReactNative)()}return(0,p.default)(e,[{key:"get",value:function(){return Y()?this.isMobile?this.longDelay:this.shortDelay:Math.min(5e3,this.shortDelay)}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Q(e,t){z(e.emulator,"Emulator should always be set here");var n=e.emulator.url;return t?"".concat(n).concat(t.startsWith("/")?t.slice(1):t):n}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var ee=function(){function e(){(0,h.default)(this,e)}return(0,p.default)(e,null,[{key:"initialize",value:function(e,t,n){this.fetchImpl=e,t&&(this.headersImpl=t),n&&(this.responseImpl=n)}},{key:"fetch",value:function(){return this.fetchImpl?this.fetchImpl:"undefined"!==typeof self&&"fetch"in self?self.fetch:void V("Could not find fetch implementation, make sure you call FetchProvider.initialize() with an appropriate polyfill")}},{key:"headers",value:function(){return this.headersImpl?this.headersImpl:"undefined"!==typeof self&&"Headers"in self?self.Headers:void V("Could not find Headers implementation, make sure you call FetchProvider.initialize() with an appropriate polyfill")}},{key:"response",value:function(){return this.responseImpl?this.responseImpl:"undefined"!==typeof self&&"Response"in self?self.Response:void V("Could not find Response implementation, make sure you call FetchProvider.initialize() with an appropriate polyfill")}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.aK=ee;var te=(l={},(0,v.default)(l,"CREDENTIAL_MISMATCH","custom-token-mismatch"),(0,v.default)(l,"MISSING_CUSTOM_TOKEN","internal-error"),(0,v.default)(l,"INVALID_IDENTIFIER","invalid-email"),(0,v.default)(l,"MISSING_CONTINUE_URI","internal-error"),(0,v.default)(l,"INVALID_PASSWORD","wrong-password"),(0,v.default)(l,"MISSING_PASSWORD","internal-error"),(0,v.default)(l,"EMAIL_EXISTS","email-already-in-use"),(0,v.default)(l,"PASSWORD_LOGIN_DISABLED","operation-not-allowed"),(0,v.default)(l,"INVALID_IDP_RESPONSE","invalid-credential"),(0,v.default)(l,"INVALID_PENDING_TOKEN","invalid-credential"),(0,v.default)(l,"FEDERATED_USER_ID_ALREADY_LINKED","credential-already-in-use"),(0,v.default)(l,"MISSING_REQ_TYPE","internal-error"),(0,v.default)(l,"EMAIL_NOT_FOUND","user-not-found"),(0,v.default)(l,"RESET_PASSWORD_EXCEED_LIMIT","too-many-requests"),(0,v.default)(l,"EXPIRED_OOB_CODE","expired-action-code"),(0,v.default)(l,"INVALID_OOB_CODE","invalid-action-code"),(0,v.default)(l,"MISSING_OOB_CODE","internal-error"),(0,v.default)(l,"CREDENTIAL_TOO_OLD_LOGIN_AGAIN","requires-recent-login"),(0,v.default)(l,"INVALID_ID_TOKEN","invalid-user-token"),(0,v.default)(l,"TOKEN_EXPIRED","user-token-expired"),(0,v.default)(l,"USER_NOT_FOUND","user-token-expired"),(0,v.default)(l,"TOO_MANY_ATTEMPTS_TRY_LATER","too-many-requests"),(0,v.default)(l,"INVALID_CODE","invalid-verification-code"),(0,v.default)(l,"INVALID_SESSION_INFO","invalid-verification-id"),(0,v.default)(l,"INVALID_TEMPORARY_PROOF","invalid-credential"),(0,v.default)(l,"MISSING_SESSION_INFO","missing-verification-id"),(0,v.default)(l,"SESSION_EXPIRED","code-expired"),(0,v.default)(l,"MISSING_ANDROID_PACKAGE_NAME","missing-android-pkg-name"),(0,v.default)(l,"UNAUTHORIZED_DOMAIN","unauthorized-continue-uri"),(0,v.default)(l,"INVALID_OAUTH_CLIENT_ID","invalid-oauth-client-id"),(0,v.default)(l,"ADMIN_ONLY_OPERATION","admin-restricted-operation"),(0,v.default)(l,"INVALID_MFA_PENDING_CREDENTIAL","invalid-multi-factor-session"),(0,v.default)(l,"MFA_ENROLLMENT_NOT_FOUND","multi-factor-info-not-found"),(0,v.default)(l,"MISSING_MFA_ENROLLMENT_ID","missing-multi-factor-info"),(0,v.default)(l,"MISSING_MFA_PENDING_CREDENTIAL","missing-multi-factor-session"),(0,v.default)(l,"SECOND_FACTOR_EXISTS","second-factor-already-in-use"),(0,v.default)(l,"SECOND_FACTOR_LIMIT_EXCEEDED","maximum-second-factor-count-exceeded"),(0,v.default)(l,"BLOCKING_FUNCTION_ERROR_RESPONSE","internal-error"),l),ne=new Z(3e4,6e4);
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function re(e,t){return e.tenantId&&!t.tenantId?Object.assign(Object.assign({},t),{tenantId:e.tenantId}):t}function ae(e,t,n,r){return ie.apply(this,arguments)}function ie(){return ie=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r,a){var i,o=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return i=o.length>4&&void 0!==o[4]?o[4]:{},e.abrupt("return",oe(t,i,(0,f.default)(regeneratorRuntime.mark((function e(){var i,o,u,s;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return i={},o={},a&&("GET"===n?o=a:i={body:JSON.stringify(a)}),u=(0,g.querystring)(Object.assign({key:t.config.apiKey},o)).slice(1),e.next=6,t._getAdditionalHeaders();case 6:return s=e.sent,s["Content-Type"]="application/json",t.languageCode&&(s["X-Firebase-Locale"]=t.languageCode),e.abrupt("return",ee.fetch()(le(t,t.config.apiHost,r,u),Object.assign({method:n,headers:s,referrerPolicy:"no-referrer"},i)));case 10:case"end":return e.stop()}}),e)})))));case 2:case"end":return e.stop()}}),e)}))),ie.apply(this,arguments)}function oe(e,t,n){return ue.apply(this,arguments)}function ue(){return ue=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o,u,s,c,l,f,h,p;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return t._canInitEmulator=!1,a=Object.assign(Object.assign({},te),n),e.prev=2,i=new de(t),e.next=6,Promise.race([r(),i.promise]);case 6:return o=e.sent,i.clearNetworkTimeout(),e.next=10,o.json();case 10:if(u=e.sent,!("needConfirmation"in u)){e.next=13;break}throw fe(t,"account-exists-with-different-credential",u);case 13:if(!o.ok||"errorMessage"in u){e.next=17;break}return e.abrupt("return",u);case 17:if(s=o.ok?u.errorMessage:u.error.message,c=s.split(" : "),l=(0,d.default)(c,2),f=l[0],h=l[1],"FEDERATED_USER_ID_ALREADY_LINKED"!==f){e.next=23;break}throw fe(t,"credential-already-in-use",u);case 23:if("EMAIL_EXISTS"!==f){e.next=27;break}throw fe(t,"email-already-in-use",u);case 27:if("USER_DISABLED"!==f){e.next=29;break}throw fe(t,"user-disabled",u);case 29:if(p=a[f]||f.toLowerCase().replace(/[_\s]+/g,"-"),!h){e.next=34;break}throw U(t,p,h);case 34:M(t,p);case 35:e.next=42;break;case 37:if(e.prev=37,e.t0=e["catch"](2),!(e.t0 instanceof g.FirebaseError)){e.next=41;break}throw e.t0;case 41:M(t,"network-request-failed");case 42:case"end":return e.stop()}}),e,null,[[2,37]])}))),ue.apply(this,arguments)}function se(e,t,n,r){return ce.apply(this,arguments)}function ce(){return ce=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r,a){var i,o,u=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return i=u.length>4&&void 0!==u[4]?u[4]:{},e.next=3,ae(t,n,r,a,i);case 3:return o=e.sent,"mfaPendingCredential"in o&&M(t,"multi-factor-auth-required",{_serverResponse:o}),e.abrupt("return",o);case 6:case"end":return e.stop()}}),e)}))),ce.apply(this,arguments)}function le(e,t,n,r){var a="".concat(t).concat(n,"?").concat(r);return e.config.emulator?Q(e.config,a):"".concat(e.config.apiScheme,"://").concat(a)}var de=function(){function e(t){var n=this;(0,h.default)(this,e),this.auth=t,this.timer=null,this.promise=new Promise((function(e,t){n.timer=setTimeout((function(){return t(L(n.auth,"network-request-failed"))}),ne.get())}))}return(0,p.default)(e,[{key:"clearNetworkTimeout",value:function(){clearTimeout(this.timer)}}]),e}();function fe(e,t,n){var r={appName:e.name};n.email&&(r.email=n.email),n.phoneNumber&&(r.phoneNumber=n.phoneNumber);var a=L(e,t,r);return a.customData._tokenResponse=n,a}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function he(e,t){return pe.apply(this,arguments)}function pe(){return pe=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",ae(t,"POST","/v1/accounts:delete",n));case 1:case"end":return e.stop()}}),e)}))),pe.apply(this,arguments)}function me(e,t){return ve.apply(this,arguments)}function ve(){return ve=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",ae(t,"POST","/v1/accounts:update",n));case 1:case"end":return e.stop()}}),e)}))),ve.apply(this,arguments)}function ge(e,t){return _e.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function _e(){return _e=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",ae(t,"POST","/v1/accounts:lookup",n));case 1:case"end":return e.stop()}}),e)}))),_e.apply(this,arguments)}function ye(e){if(e)try{var t=new Date(Number(e));if(!isNaN(t.getTime()))return t.toUTCString()}catch(n){}}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function be(e){var t=arguments.length>1&&void 0!==arguments[1]&&arguments[1];return(0,g.getModularInstance)(e).getIdToken(t)}function we(e){return ke.apply(this,arguments)}function ke(){return ke=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r,a,i,o,u,s=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=s.length>1&&void 0!==s[1]&&s[1],r=(0,g.getModularInstance)(t),e.next=4,r.getIdToken(n);case 4:return a=e.sent,i=xe(a),B(i&&i.exp&&i.auth_time&&i.iat,r.auth,"internal-error"),o="object"===typeof i.firebase?i.firebase:void 0,u=null===o||void 0===o?void 0:o["sign_in_provider"],e.abrupt("return",{claims:i,token:a,authTime:ye(Ie(i.auth_time)),issuedAtTime:ye(Ie(i.iat)),expirationTime:ye(Ie(i.exp)),signInProvider:u||null,signInSecondFactor:(null===o||void 0===o?void 0:o["sign_in_second_factor"])||null});case 10:case"end":return e.stop()}}),e)}))),ke.apply(this,arguments)}function Ie(e){return 1e3*Number(e)}function xe(e){var t,n=e.split("."),r=(0,d.default)(n,3),a=r[0],i=r[1],o=r[2];if(void 0===a||void 0===i||void 0===o)return D("JWT malformed, contained fewer than 3 sections"),null;try{var u=(0,g.base64Decode)(i);return u?JSON.parse(u):(D("Failed to decode base64 JWT payload"),null)}catch(s){return D("Caught error parsing JWT payload as JSON",null===(t=s)||void 0===t?void 0:t.toString()),null}}function Re(e){var t=xe(e);return B(t,"internal-error"),B("undefined"!==typeof t.exp,"internal-error"),B("undefined"!==typeof t.iat,"internal-error"),Number(t.exp)-Number(t.iat)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Ae(e,t){return Ee.apply(this,arguments)}function Ee(){return Ee=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(r=a.length>2&&void 0!==a[2]&&a[2],!r){e.next=3;break}return e.abrupt("return",n);case 3:return e.prev=3,e.next=6,n;case 6:return e.abrupt("return",e.sent);case 9:if(e.prev=9,e.t0=e["catch"](3),!(e.t0 instanceof g.FirebaseError&&Te(e.t0))){e.next=15;break}if(t.auth.currentUser!==t){e.next=15;break}return e.next=15,t.auth.signOut();case 15:throw e.t0;case 16:case"end":return e.stop()}}),e,null,[[3,9]])}))),Ee.apply(this,arguments)}function Te(e){var t=e.code;return t==="auth/".concat("user-disabled")||t==="auth/".concat("user-token-expired")}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var Se=function(){function e(t){(0,h.default)(this,e),this.user=t,this.isRunning=!1,this.timerId=null,this.errorBackoff=3e4}return(0,p.default)(e,[{key:"_start",value:function(){this.isRunning||(this.isRunning=!0,this.schedule())}},{key:"_stop",value:function(){this.isRunning&&(this.isRunning=!1,null!==this.timerId&&clearTimeout(this.timerId))}},{key:"getInterval",value:function(e){var t;if(e){var n=this.errorBackoff;return this.errorBackoff=Math.min(2*this.errorBackoff,96e4),n}this.errorBackoff=3e4;var r=null!==(t=this.user.stsTokenManager.expirationTime)&&void 0!==t?t:0,a=r-Date.now()-3e5;return Math.max(0,a)}},{key:"schedule",value:function(){var e=this,t=arguments.length>0&&void 0!==arguments[0]&&arguments[0];if(this.isRunning){var n=this.getInterval(t);this.timerId=setTimeout((0,f.default)(regeneratorRuntime.mark((function t(){return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:return t.next=2,e.iteration();case 2:case"end":return t.stop()}}),t)}))),n)}}},{key:"iteration",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.prev=0,e.next=3,this.user.getIdToken(!0);case 3:e.next=9;break;case 5:return e.prev=5,e.t0=e["catch"](0),(null===(t=e.t0)||void 0===t?void 0:t.code)==="auth/".concat("network-request-failed")&&this.schedule(!0),e.abrupt("return");case 9:this.schedule();case 10:case"end":return e.stop()}}),e,this,[[0,5]])})));function t(){return e.apply(this,arguments)}return t}()}]),e}(),Oe=function(){function e(t,n){(0,h.default)(this,e),this.createdAt=t,this.lastLoginAt=n,this._initializeTime()}return(0,p.default)(e,[{key:"_initializeTime",value:function(){this.lastSignInTime=ye(this.lastLoginAt),this.creationTime=ye(this.createdAt)}},{key:"_copy",value:function(e){this.createdAt=e.createdAt,this.lastLoginAt=e.lastLoginAt,this._initializeTime()}},{key:"toJSON",value:function(){return{createdAt:this.createdAt,lastLoginAt:this.lastLoginAt}}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function Pe(e){return Ce.apply(this,arguments)}function Ce(){return Ce=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r,a,i,o,u,s,c,l,d,f;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=t.auth,e.next=3,t.getIdToken();case 3:return a=e.sent,e.next=6,Ae(t,ge(r,{idToken:a}));case 6:i=e.sent,B(null===i||void 0===i?void 0:i.users.length,r,"internal-error"),o=i.users[0],t._notifyReloadListener(o),u=(null===(n=o.providerUserInfo)||void 0===n?void 0:n.length)?Le(o.providerUserInfo):[],s=Me(t.providerData,u),c=t.isAnonymous,l=!(t.email&&o.passwordHash)&&!(null===s||void 0===s?void 0:s.length),d=!!c&&l,f={uid:o.localId,displayName:o.displayName||null,photoURL:o.photoUrl||null,email:o.email||null,emailVerified:o.emailVerified||!1,phoneNumber:o.phoneNumber||null,tenantId:o.tenantId||null,providerData:s,metadata:new Oe(o.createdAt,o.lastLoginAt),isAnonymous:d},Object.assign(t,f);case 17:case"end":return e.stop()}}),e)}))),Ce.apply(this,arguments)}function Ne(e){return De.apply(this,arguments)}function De(){return De=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=(0,g.getModularInstance)(t),e.next=3,Pe(n);case 3:return e.next=5,n.auth._persistUserIfCurrent(n);case 5:n.auth._notifyListenersIfCurrent(n);case 6:case"end":return e.stop()}}),e)}))),De.apply(this,arguments)}function Me(e,t){var n=e.filter((function(e){return!t.some((function(t){return t.providerId===e.providerId}))}));return[].concat((0,m.default)(n),(0,m.default)(t))}function Le(e){return e.map((function(e){var t=e.providerId,n=(0,y.__rest)(e,["providerId"]);return{providerId:t,uid:n.rawId||"",displayName:n.displayName||null,email:n.email||null,phoneNumber:n.phoneNumber||null,photoURL:n.photoUrl||null}}))}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Ue(e,t){return je.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function je(){return je=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,oe(t,{},(0,f.default)(regeneratorRuntime.mark((function e(){var r,a,i,o,u,s;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=(0,g.querystring)({grant_type:"refresh_token",refresh_token:n}).slice(1),a=t.config,i=a.tokenApiHost,o=a.apiKey,u=le(t,i,"/v1/token","key=".concat(o)),e.next=5,t._getAdditionalHeaders();case 5:return s=e.sent,s["Content-Type"]="application/x-www-form-urlencoded",e.abrupt("return",ee.fetch()(u,{method:"POST",headers:s,body:r}));case 8:case"end":return e.stop()}}),e)}))));case 2:return r=e.sent,e.abrupt("return",{accessToken:r.access_token,expiresIn:r.expires_in,refreshToken:r.refresh_token});case 4:case"end":return e.stop()}}),e)}))),je.apply(this,arguments)}var Fe=function(){function e(){(0,h.default)(this,e),this.refreshToken=null,this.accessToken=null,this.expirationTime=null}return(0,p.default)(e,[{key:"updateFromServerResponse",value:function(e){B(e.idToken,"internal-error"),B("undefined"!==typeof e.idToken,"internal-error"),B("undefined"!==typeof e.refreshToken,"internal-error");var t="expiresIn"in e&&"undefined"!==typeof e.expiresIn?Number(e.expiresIn):Re(e.idToken);this.updateTokensAndExpiration(e.idToken,e.refreshToken,t)}},{key:"getToken",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(n=r.length>1&&void 0!==r[1]&&r[1],B(!this.accessToken||this.refreshToken,t,"user-token-expired"),n||!this.accessToken||this.isExpired){e.next=4;break}return e.abrupt("return",this.accessToken);case 4:if(!this.refreshToken){e.next=8;break}return e.next=7,this.refresh(t,this.refreshToken);case 7:return e.abrupt("return",this.accessToken);case 8:return e.abrupt("return",null);case 9:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"clearRefreshToken",value:function(){this.refreshToken=null}},{key:"refresh",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,Ue(t,n);case 2:r=e.sent,a=r.accessToken,i=r.refreshToken,o=r.expiresIn,this.updateTokensAndExpiration(a,i,Number(o));case 7:case"end":return e.stop()}}),e,this)})));function t(t,n){return e.apply(this,arguments)}return t}()},{key:"updateTokensAndExpiration",value:function(e,t,n){this.refreshToken=t||null,this.accessToken=e||null,this.expirationTime=Date.now()+1e3*n}},{key:"toJSON",value:function(){return{refreshToken:this.refreshToken,accessToken:this.accessToken,expirationTime:this.expirationTime}}},{key:"_assign",value:function(e){this.accessToken=e.accessToken,this.refreshToken=e.refreshToken,this.expirationTime=e.expirationTime}},{key:"_clone",value:function(){return Object.assign(new e,this.toJSON())}},{key:"_performRefresh",value:function(){return V("not implemented")}},{key:"isExpired",get:function(){return!this.expirationTime||Date.now()>this.expirationTime-3e4}}],[{key:"fromJSON",value:function(t,n){var r=n.refreshToken,a=n.accessToken,i=n.expirationTime,o=new e;return r&&(B("string"===typeof r,"internal-error",{appName:t}),o.refreshToken=r),a&&(B("string"===typeof a,"internal-error",{appName:t}),o.accessToken=a),i&&(B("number"===typeof i,"internal-error",{appName:t}),o.expirationTime=i),o}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Be(e,t){B("string"===typeof e||"undefined"===typeof e,"internal-error",{appName:t})}var Ve=function(){function e(t){(0,h.default)(this,e);var n=t.uid,r=t.auth,a=t.stsTokenManager,i=(0,y.__rest)(t,["uid","auth","stsTokenManager"]);this.providerId="firebase",this.proactiveRefresh=new Se(this),this.reloadUserInfo=null,this.reloadListener=null,this.uid=n,this.auth=r,this.stsTokenManager=a,this.accessToken=a.accessToken,this.displayName=i.displayName||null,this.email=i.email||null,this.emailVerified=i.emailVerified||!1,this.phoneNumber=i.phoneNumber||null,this.photoURL=i.photoURL||null,this.isAnonymous=i.isAnonymous||!1,this.tenantId=i.tenantId||null,this.providerData=i.providerData?(0,m.default)(i.providerData):[],this.metadata=new Oe(i.createdAt||void 0,i.lastLoginAt||void 0)}return(0,p.default)(e,[{key:"getIdToken",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,Ae(this,this.stsTokenManager.getToken(this.auth,t));case 2:if(n=e.sent,B(n,this.auth,"internal-error"),this.accessToken===n){e.next=9;break}return this.accessToken=n,e.next=8,this.auth._persistUserIfCurrent(this);case 8:this.auth._notifyListenersIfCurrent(this);case 9:return e.abrupt("return",n);case 10:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"getIdTokenResult",value:function(e){return we(this,e)}},{key:"reload",value:function(){return Ne(this)}},{key:"_assign",value:function(e){this!==e&&(B(this.uid===e.uid,this.auth,"internal-error"),this.displayName=e.displayName,this.photoURL=e.photoURL,this.email=e.email,this.emailVerified=e.emailVerified,this.phoneNumber=e.phoneNumber,this.isAnonymous=e.isAnonymous,this.tenantId=e.tenantId,this.providerData=e.providerData.map((function(e){return Object.assign({},e)})),this.metadata._copy(e.metadata),this.stsTokenManager._assign(e.stsTokenManager))}},{key:"_clone",value:function(t){return new e(Object.assign(Object.assign({},this),{auth:t,stsTokenManager:this.stsTokenManager._clone()}))}},{key:"_onReload",value:function(e){B(!this.reloadListener,this.auth,"internal-error"),this.reloadListener=e,this.reloadUserInfo&&(this._notifyReloadListener(this.reloadUserInfo),this.reloadUserInfo=null)}},{key:"_notifyReloadListener",value:function(e){this.reloadListener?this.reloadListener(e):this.reloadUserInfo=e}},{key:"_startProactiveRefresh",value:function(){this.proactiveRefresh._start()}},{key:"_stopProactiveRefresh",value:function(){this.proactiveRefresh._stop()}},{key:"_updateTokensIfNecessary",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r,a=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(n=a.length>1&&void 0!==a[1]&&a[1],r=!1,t.idToken&&t.idToken!==this.stsTokenManager.accessToken&&(this.stsTokenManager.updateFromServerResponse(t),r=!0),!n){e.next=6;break}return e.next=6,Pe(this);case 6:return e.next=8,this.auth._persistUserIfCurrent(this);case 8:r&&this.auth._notifyListenersIfCurrent(this);case 9:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"delete",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.getIdToken();case 2:return t=e.sent,e.next=5,Ae(this,he(this.auth,{idToken:t}));case 5:return this.stsTokenManager.clearRefreshToken(),e.abrupt("return",this.auth.signOut());case 7:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"toJSON",value:function(){return Object.assign(Object.assign({uid:this.uid,email:this.email||void 0,emailVerified:this.emailVerified,displayName:this.displayName||void 0,isAnonymous:this.isAnonymous,photoURL:this.photoURL||void 0,phoneNumber:this.phoneNumber||void 0,tenantId:this.tenantId||void 0,providerData:this.providerData.map((function(e){return Object.assign({},e)})),stsTokenManager:this.stsTokenManager.toJSON(),_redirectEventId:this._redirectEventId},this.metadata.toJSON()),{apiKey:this.auth.config.apiKey,appName:this.auth.name})}},{key:"refreshToken",get:function(){return this.stsTokenManager.refreshToken||""}}],[{key:"_fromJSON",value:function(t,n){var r,a,i,o,u,s,c,l,d=null!==(r=n.displayName)&&void 0!==r?r:void 0,f=null!==(a=n.email)&&void 0!==a?a:void 0,h=null!==(i=n.phoneNumber)&&void 0!==i?i:void 0,p=null!==(o=n.photoURL)&&void 0!==o?o:void 0,m=null!==(u=n.tenantId)&&void 0!==u?u:void 0,v=null!==(s=n._redirectEventId)&&void 0!==s?s:void 0,g=null!==(c=n.createdAt)&&void 0!==c?c:void 0,_=null!==(l=n.lastLoginAt)&&void 0!==l?l:void 0,y=n.uid,b=n.emailVerified,w=n.isAnonymous,k=n.providerData,I=n.stsTokenManager;B(y&&I,t,"internal-error");var x=Fe.fromJSON(this.name,I);B("string"===typeof y,t,"internal-error"),Be(d,t.name),Be(f,t.name),B("boolean"===typeof b,t,"internal-error"),B("boolean"===typeof w,t,"internal-error"),Be(h,t.name),Be(p,t.name),Be(m,t.name),Be(v,t.name),Be(g,t.name),Be(_,t.name);var R=new e({uid:y,auth:t,email:f,emailVerified:b,displayName:d,isAnonymous:w,photoURL:p,phoneNumber:h,tenantId:m,stsTokenManager:x,createdAt:g,lastLoginAt:_});return k&&Array.isArray(k)&&(R.providerData=k.map((function(e){return Object.assign({},e)}))),v&&(R._redirectEventId=v),R}},{key:"_fromIdTokenResponse",value:function(){var t=(0,f.default)(regeneratorRuntime.mark((function t(n,r){var a,i,o,u=arguments;return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:return a=u.length>2&&void 0!==u[2]&&u[2],i=new Fe,i.updateFromServerResponse(r),o=new e({uid:r.localId,auth:n,stsTokenManager:i,isAnonymous:a}),t.next=6,Pe(o);case 6:return t.abrupt("return",o);case 7:case"end":return t.stop()}}),t)})));function n(e,n){return t.apply(this,arguments)}return n}()}]),e}();
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.aF=Ve;var ze=function(){function e(){(0,h.default)(this,e),this.type="NONE",this.storage={}}return(0,p.default)(e,[{key:"_isAvailable",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",!0);case 1:case"end":return e.stop()}}),e)})));function t(){return e.apply(this,arguments)}return t}()},{key:"_set",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:this.storage[t]=n;case 1:case"end":return e.stop()}}),e,this)})));function t(t,n){return e.apply(this,arguments)}return t}()},{key:"_get",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=this.storage[t],e.abrupt("return",void 0===n?null:n);case 2:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_remove",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:delete this.storage[t];case 1:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_addListener",value:function(e,t){}},{key:"_removeListener",value:function(e,t){}}]),e}();ze.type="NONE";var $e=ze;
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function We(e,t,n){return"firebase".concat(":",e,":").concat(t,":").concat(n)}t.L=$e;var He=function(){function e(t,n,r){(0,h.default)(this,e),this.persistence=t,this.auth=n,this.userKey=r;var a=this.auth,i=a.config,o=a.name;this.fullUserKey=We(this.userKey,i.apiKey,o),this.fullPersistenceKey=We("persistence",i.apiKey,o),this.boundEventHandler=n._onStorageEvent.bind(n),this.persistence._addListener(this.fullUserKey,this.boundEventHandler)}return(0,p.default)(e,[{key:"setCurrentUser",value:function(e){return this.persistence._set(this.fullUserKey,e.toJSON())}},{key:"getCurrentUser",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.persistence._get(this.fullUserKey);case 2:return t=e.sent,e.abrupt("return",t?Ve._fromJSON(this.auth,t):null);case 4:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"removeCurrentUser",value:function(){return this.persistence._remove(this.fullUserKey)}},{key:"savePersistenceForRedirect",value:function(){return this.persistence._set(this.fullPersistenceKey,this.persistence.type)}},{key:"setPersistence",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(this.persistence!==t){e.next=2;break}return e.abrupt("return");case 2:return e.next=4,this.getCurrentUser();case 4:return n=e.sent,e.next=7,this.removeCurrentUser();case 7:if(this.persistence=t,!n){e.next=10;break}return e.abrupt("return",this.setCurrentUser(n));case 10:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"delete",value:function(){this.persistence._removeListener(this.fullUserKey,this.boundEventHandler)}}],[{key:"create",value:function(){var t=(0,f.default)(regeneratorRuntime.mark((function t(n,r){var a,i,o,u,s,l,d,h,p,m,v,g=arguments;return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:if(a=g.length>2&&void 0!==g[2]?g[2]:"authUser",r.length){t.next=3;break}return t.abrupt("return",new e(W($e),n,a));case 3:return t.next=5,Promise.all(r.map(function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,t._isAvailable();case 2:if(!e.sent){e.next=4;break}return e.abrupt("return",t);case 4:return e.abrupt("return",void 0);case 5:case"end":return e.stop()}}),e)})));return function(t){return e.apply(this,arguments)}}()));case 5:i=t.sent.filter((function(e){return e})),o=i[0]||W($e),u=We(a,n.config.apiKey,n.name),s=null,l=(0,c.default)(r),t.prev=10,l.s();case 12:if((d=l.n()).done){t.next=29;break}return h=d.value,t.prev=14,t.next=17,h._get(u);case 17:if(p=t.sent,!p){t.next=23;break}return m=Ve._fromJSON(n,p),h!==o&&(s=m),o=h,t.abrupt("break",29);case 23:t.next=27;break;case 25:t.prev=25,t.t0=t["catch"](14);case 27:t.next=12;break;case 29:t.next=34;break;case 31:t.prev=31,t.t1=t["catch"](10),l.e(t.t1);case 34:return t.prev=34,l.f(),t.finish(34);case 37:if(v=i.filter((function(e){return e._shouldAllowMigration})),o._shouldAllowMigration&&v.length){t.next=40;break}return t.abrupt("return",new e(o,n,a));case 40:if(o=v[0],!s){t.next=44;break}return t.next=44,o._set(u,s.toJSON());case 44:return t.next=46,Promise.all(r.map(function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(t===o){e.next=8;break}return e.prev=1,e.next=4,t._remove(u);case 4:e.next=8;break;case 6:e.prev=6,e.t0=e["catch"](1);case 8:case"end":return e.stop()}}),e,null,[[1,6]])})));return function(t){return e.apply(this,arguments)}}()));case 46:return t.abrupt("return",new e(o,n,a));case 47:case"end":return t.stop()}}),t,null,[[10,31,34,37],[14,25]])})));function n(e,n){return t.apply(this,arguments)}return n}()}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Ge(e){var t=e.toLowerCase();if(t.includes("opera/")||t.includes("opr/")||t.includes("opios/"))return"Opera";if(Ye(t))return"IEMobile";if(t.includes("msie")||t.includes("trident/"))return"IE";if(t.includes("edge/"))return"Edge";if(qe(t))return"Firefox";if(t.includes("silk/"))return"Silk";if(Ze(t))return"Blackberry";if(Qe(t))return"Webos";if(Ke(t))return"Safari";if((t.includes("chrome/")||Je(t))&&!t.includes("edge/"))return"Chrome";if(Xe(t))return"Android";var n=/([a-zA-Z\d\.]+)\/[a-zA-Z\d\.]*$/,r=e.match(n);return 2===(null===r||void 0===r?void 0:r.length)?r[1]:"Other"}function qe(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)();return/firefox\//i.test(e)}function Ke(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)(),t=e.toLowerCase();return t.includes("safari/")&&!t.includes("chrome/")&&!t.includes("crios/")&&!t.includes("android")}function Je(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)();return/crios\//i.test(e)}function Ye(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)();return/iemobile/i.test(e)}function Xe(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)();return/android/i.test(e)}function Ze(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)();return/blackberry/i.test(e)}function Qe(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)();return/webos/i.test(e)}function et(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)();return/iphone|ipad|ipod/i.test(e)||/macintosh/i.test(e)&&/mobile/i.test(e)}function tt(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)();return/(iPad|iPhone|iPod).*OS 7_\d/i.test(e)||/(iPad|iPhone|iPod).*OS 8_\d/i.test(e)}function nt(){var e,t=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)();return et(t)&&!!(null===(e=window.navigator)||void 0===e?void 0:e.standalone)}function rt(){return(0,g.isIE)()&&10===document.documentMode}function at(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,g.getUA)();return et(e)||Xe(e)||Qe(e)||Ze(e)||/windows phone/i.test(e)||Ye(e)}function it(){try{return!(!window||window===window.top)}catch(e){return!1}}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function ot(e){var t,n=arguments.length>1&&void 0!==arguments[1]?arguments[1]:[];switch(e){case"Browser":t=Ge((0,g.getUA)());break;case"Worker":t="".concat(Ge((0,g.getUA)()),"-").concat(e);break;default:t=e}var r=n.length?n.join(","):"FirebaseCore-web";return"".concat(t,"/","JsCore","/").concat(_.SDK_VERSION,"/").concat(r)}
/**
 * @license
 * Copyright 2022 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var ut=function(){function e(t){(0,h.default)(this,e),this.auth=t,this.queue=[]}return(0,p.default)(e,[{key:"pushCallback",value:function(e,t){var n=this,r=function(t){return new Promise((function(n,r){try{var a=e(t);n(a)}catch(i){r(i)}}))};r.onAbort=t,this.queue.push(r);var a=this.queue.length-1;return function(){n.queue[a]=function(){return Promise.resolve()}}}},{key:"runMiddleware",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r,a,i,o,u,s,l;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(this.auth.currentUser!==t){e.next=2;break}return e.abrupt("return");case 2:r=[],e.prev=3,a=(0,c.default)(this.queue),e.prev=5,a.s();case 7:if((i=a.n()).done){e.next=14;break}return o=i.value,e.next=11,o(t);case 11:o.onAbort&&r.push(o.onAbort);case 12:e.next=7;break;case 14:e.next=19;break;case 16:e.prev=16,e.t0=e["catch"](5),a.e(e.t0);case 19:return e.prev=19,a.f(),e.finish(19);case 22:e.next=30;break;case 24:e.prev=24,e.t1=e["catch"](3),r.reverse(),u=(0,c.default)(r);try{for(u.s();!(s=u.n()).done;){l=s.value;try{l()}catch(d){}}}catch(f){u.e(f)}finally{u.f()}throw this.auth._errorFactory.create("login-blocked",{originalMessage:null===(n=e.t1)||void 0===n?void 0:n.message});case 30:case"end":return e.stop()}}),e,this,[[3,24],[5,16,19,22]])})));function t(t){return e.apply(this,arguments)}return t}()}]),e}(),st=function(){function e(t,n,r){(0,h.default)(this,e),this.app=t,this.heartbeatServiceProvider=n,this.config=r,this.currentUser=null,this.emulatorConfig=null,this.operations=Promise.resolve(),this.authStateSubscription=new lt(this),this.idTokenSubscription=new lt(this),this.beforeStateQueue=new ut(this),this.redirectUser=null,this.isProactiveRefreshEnabled=!1,this._canInitEmulator=!0,this._isInitialized=!1,this._deleted=!1,this._initializationPromise=null,this._popupRedirectResolver=null,this._errorFactory=P,this.lastNotifiedUid=void 0,this.languageCode=null,this.tenantId=null,this.settings={appVerificationDisabledForTesting:!1},this.frameworks=[],this.name=t.name,this.clientVersion=r.sdkClientVersion}return(0,p.default)(e,[{key:"_initializeWithPersistence",value:function(e,t){var n=this;return t&&(this._popupRedirectResolver=W(t)),this._initializationPromise=this.queue((0,f.default)(regeneratorRuntime.mark((function r(){var a,i;return regeneratorRuntime.wrap((function(r){while(1)switch(r.prev=r.next){case 0:if(!n._deleted){r.next=2;break}return r.abrupt("return");case 2:return r.next=4,He.create(n,e);case 4:if(n.persistenceManager=r.sent,!n._deleted){r.next=7;break}return r.abrupt("return");case 7:if(!(null===(a=n._popupRedirectResolver)||void 0===a?void 0:a._shouldInitProactively)){r.next=15;break}return r.prev=8,r.next=11,n._popupRedirectResolver._initialize(n);case 11:r.next=15;break;case 13:r.prev=13,r.t0=r["catch"](8);case 15:return r.next=17,n.initializeCurrentUser(t);case 17:if(n.lastNotifiedUid=(null===(i=n.currentUser)||void 0===i?void 0:i.uid)||null,!n._deleted){r.next=20;break}return r.abrupt("return");case 20:n._isInitialized=!0;case 21:case"end":return r.stop()}}),r,null,[[8,13]])})))),this._initializationPromise}},{key:"_onStorageEvent",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(!this._deleted){e.next=2;break}return e.abrupt("return");case 2:return e.next=4,this.assertedPersistence.getCurrentUser();case 4:if(t=e.sent,this.currentUser||t){e.next=7;break}return e.abrupt("return");case 7:if(!this.currentUser||!t||this.currentUser.uid!==t.uid){e.next=12;break}return this._currentUser._assign(t),e.next=11,this.currentUser.getIdToken();case 11:return e.abrupt("return");case 12:return e.next=14,this._updateCurrentUser(t,!0);case 14:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"initializeCurrentUser",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r,a,i,o,u,s;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.assertedPersistence.getCurrentUser();case 2:if(r=e.sent,a=r,i=!1,!t||!this.config.authDomain){e.next=14;break}return e.next=8,this.getOrInitRedirectPersistenceManager();case 8:return o=null===(n=this.redirectUser)||void 0===n?void 0:n._redirectEventId,u=null===a||void 0===a?void 0:a._redirectEventId,e.next=12,this.tryRedirectSignIn(t);case 12:s=e.sent,o&&o!==u||!(null===s||void 0===s?void 0:s.user)||(a=s.user,i=!0);case 14:if(a){e.next=16;break}return e.abrupt("return",this.directlySetCurrentUser(null));case 16:if(a._redirectEventId){e.next=32;break}if(!i){e.next=27;break}return e.prev=18,e.next=21,this.beforeStateQueue.runMiddleware(a);case 21:e.next=27;break;case 23:e.prev=23,e.t0=e["catch"](18),a=r,this._popupRedirectResolver._overrideRedirectResult(this,(function(){return Promise.reject(e.t0)}));case 27:if(!a){e.next=31;break}return e.abrupt("return",this.reloadAndSetCurrentUserOrClear(a));case 31:return e.abrupt("return",this.directlySetCurrentUser(null));case 32:return B(this._popupRedirectResolver,this,"argument-error"),e.next=35,this.getOrInitRedirectPersistenceManager();case 35:if(!this.redirectUser||this.redirectUser._redirectEventId!==a._redirectEventId){e.next=37;break}return e.abrupt("return",this.directlySetCurrentUser(a));case 37:return e.abrupt("return",this.reloadAndSetCurrentUserOrClear(a));case 38:case"end":return e.stop()}}),e,this,[[18,23]])})));function t(t){return e.apply(this,arguments)}return t}()},{key:"tryRedirectSignIn",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=null,e.prev=1,e.next=4,this._popupRedirectResolver._completeRedirectFn(this,t,!0);case 4:n=e.sent,e.next=11;break;case 7:return e.prev=7,e.t0=e["catch"](1),e.next=11,this._setRedirectUser(null);case 11:return e.abrupt("return",n);case 12:case"end":return e.stop()}}),e,this,[[1,7]])})));function t(t){return e.apply(this,arguments)}return t}()},{key:"reloadAndSetCurrentUserOrClear",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.prev=0,e.next=3,Pe(t);case 3:e.next=9;break;case 5:if(e.prev=5,e.t0=e["catch"](0),(null===(n=e.t0)||void 0===n?void 0:n.code)==="auth/".concat("network-request-failed")){e.next=9;break}return e.abrupt("return",this.directlySetCurrentUser(null));case 9:return e.abrupt("return",this.directlySetCurrentUser(t));case 10:case"end":return e.stop()}}),e,this,[[0,5]])})));function t(t){return e.apply(this,arguments)}return t}()},{key:"useDeviceLanguage",value:function(){this.languageCode=X()}},{key:"_delete",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:this._deleted=!0;case 1:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"updateCurrentUser",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=t?(0,g.getModularInstance)(t):null,n&&B(n.auth.config.apiKey===this.config.apiKey,this,"invalid-user-token"),e.abrupt("return",this._updateCurrentUser(n&&n._clone(this)));case 3:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_updateCurrentUser",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r=this,a=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(n=a.length>1&&void 0!==a[1]&&a[1],!this._deleted){e.next=3;break}return e.abrupt("return");case 3:if(t&&B(this.tenantId===t.tenantId,this,"tenant-id-mismatch"),n){e.next=7;break}return e.next=7,this.beforeStateQueue.runMiddleware(t);case 7:return e.abrupt("return",this.queue((0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,r.directlySetCurrentUser(t);case 2:r.notifyAuthListeners();case 3:case"end":return e.stop()}}),e)})))));case 8:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"signOut",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.beforeStateQueue.runMiddleware(null);case 2:if(!this.redirectPersistenceManager&&!this._popupRedirectResolver){e.next=5;break}return e.next=5,this._setRedirectUser(null);case 5:return e.abrupt("return",this._updateCurrentUser(null,!0));case 6:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"setPersistence",value:function(e){var t=this;return this.queue((0,f.default)(regeneratorRuntime.mark((function n(){return regeneratorRuntime.wrap((function(n){while(1)switch(n.prev=n.next){case 0:return n.next=2,t.assertedPersistence.setPersistence(W(e));case 2:case"end":return n.stop()}}),n)}))))}},{key:"_getPersistence",value:function(){return this.assertedPersistence.persistence.type}},{key:"_updateErrorMap",value:function(e){this._errorFactory=new g.ErrorFactory("auth","Firebase",e())}},{key:"onAuthStateChanged",value:function(e,t,n){return this.registerStateListener(this.authStateSubscription,e,t,n)}},{key:"beforeAuthStateChanged",value:function(e,t){return this.beforeStateQueue.pushCallback(e,t)}},{key:"onIdTokenChanged",value:function(e,t,n){return this.registerStateListener(this.idTokenSubscription,e,t,n)}},{key:"toJSON",value:function(){var e;return{apiKey:this.config.apiKey,authDomain:this.config.authDomain,appName:this.name,currentUser:null===(e=this._currentUser)||void 0===e?void 0:e.toJSON()}}},{key:"_setRedirectUser",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.getOrInitRedirectPersistenceManager(n);case 2:return r=e.sent,e.abrupt("return",null===t?r.removeCurrentUser():r.setCurrentUser(t));case 4:case"end":return e.stop()}}),e,this)})));function t(t,n){return e.apply(this,arguments)}return t}()},{key:"getOrInitRedirectPersistenceManager",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(this.redirectPersistenceManager){e.next=9;break}return n=t&&W(t)||this._popupRedirectResolver,B(n,this,"argument-error"),e.next=5,He.create(this,[W(n._redirectPersistence)],"redirectUser");case 5:return this.redirectPersistenceManager=e.sent,e.next=8,this.redirectPersistenceManager.getCurrentUser();case 8:this.redirectUser=e.sent;case 9:return e.abrupt("return",this.redirectPersistenceManager);case 10:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_redirectUserForId",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(!this._isInitialized){e.next=3;break}return e.next=3,this.queue((0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:case"end":return e.stop()}}),e)}))));case 3:if((null===(n=this._currentUser)||void 0===n?void 0:n._redirectEventId)!==t){e.next=5;break}return e.abrupt("return",this._currentUser);case 5:if((null===(r=this.redirectUser)||void 0===r?void 0:r._redirectEventId)!==t){e.next=7;break}return e.abrupt("return",this.redirectUser);case 7:return e.abrupt("return",null);case 8:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_persistUserIfCurrent",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n=this;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(t!==this.currentUser){e.next=2;break}return e.abrupt("return",this.queue((0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",n.directlySetCurrentUser(t));case 1:case"end":return e.stop()}}),e)})))));case 2:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_notifyListenersIfCurrent",value:function(e){e===this.currentUser&&this.notifyAuthListeners()}},{key:"_key",value:function(){return"".concat(this.config.authDomain,":").concat(this.config.apiKey,":").concat(this.name)}},{key:"_startProactiveRefresh",value:function(){this.isProactiveRefreshEnabled=!0,this.currentUser&&this._currentUser._startProactiveRefresh()}},{key:"_stopProactiveRefresh",value:function(){this.isProactiveRefreshEnabled=!1,this.currentUser&&this._currentUser._stopProactiveRefresh()}},{key:"notifyAuthListeners",value:function(){var e,t;if(this._isInitialized){this.idTokenSubscription.next(this.currentUser);var n=null!==(t=null===(e=this.currentUser)||void 0===e?void 0:e.uid)&&void 0!==t?t:null;this.lastNotifiedUid!==n&&(this.lastNotifiedUid=n,this.authStateSubscription.next(this.currentUser))}}},{key:"registerStateListener",value:function(e,t,n,r){var a=this;if(this._deleted)return function(){};var i="function"===typeof t?t:t.next.bind(t),o=this._isInitialized?Promise.resolve():this._initializationPromise;return B(o,this,"internal-error"),o.then((function(){return i(a.currentUser)})),"function"===typeof t?e.addObserver(t,n,r):e.addObserver(t)}},{key:"directlySetCurrentUser",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(this.currentUser&&this.currentUser!==t&&(this._currentUser._stopProactiveRefresh(),t&&this.isProactiveRefreshEnabled&&t._startProactiveRefresh()),this.currentUser=t,!t){e.next=7;break}return e.next=5,this.assertedPersistence.setCurrentUser(t);case 5:e.next=9;break;case 7:return e.next=9,this.assertedPersistence.removeCurrentUser();case 9:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"queue",value:function(e){return this.operations=this.operations.then(e,e),this.operations}},{key:"_logFramework",value:function(e){e&&!this.frameworks.includes(e)&&(this.frameworks.push(e),this.frameworks.sort(),this.clientVersion=ot(this.config.clientPlatform,this._getFrameworks()))}},{key:"_getFrameworks",value:function(){return this.frameworks}},{key:"_getAdditionalHeaders",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t,n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=(0,v.default)({},"X-Client-Version",this.clientVersion),this.app.options.appId&&(n["X-Firebase-gmpid"]=this.app.options.appId),e.next=4,null===(t=this.heartbeatServiceProvider.getImmediate({optional:!0}))||void 0===t?void 0:t.getHeartbeatsHeader();case 4:return r=e.sent,r&&(n["X-Firebase-Client"]=r),e.abrupt("return",n);case 7:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"_currentUser",get:function(){return this.currentUser}},{key:"assertedPersistence",get:function(){return B(this.persistenceManager,this,"internal-error"),this.persistenceManager}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function ct(e){return(0,g.getModularInstance)(e)}t.aG=st;var lt=function(){function e(t){var n=this;(0,h.default)(this,e),this.auth=t,this.observer=null,this.addObserver=(0,g.createSubscribe)((function(e){return n.observer=e}))}return(0,p.default)(e,[{key:"next",get:function(){return B(this.observer,this.auth,"internal-error"),this.observer.next.bind(this.observer)}}]),e}();function dt(e,t,n){var r=ct(e);B(r._canInitEmulator,r,"emulator-config-failed"),B(/^https?:\/\//.test(t),r,"invalid-emulator-scheme");var a=!!(null===n||void 0===n?void 0:n.disableWarnings),i=ft(t),o=ht(t),u=o.host,s=o.port,c=null===s?"":":".concat(s);r.config.emulator={url:"".concat(i,"//").concat(u).concat(c,"/")},r.settings.appVerificationDisabledForTesting=!0,r.emulatorConfig=Object.freeze({host:u,port:s,protocol:i.replace(":",""),options:Object.freeze({disableWarnings:a})}),a||mt()}function ft(e){var t=e.indexOf(":");return t<0?"":e.substr(0,t+1)}function ht(e){var t=ft(e),n=/(\/\/)?([^?#/]+)/.exec(e.substr(t.length));if(!n)return{host:"",port:null};var r=n[2].split("@").pop()||"",a=/^(\[[^\]]+\])(:|$)/.exec(r);if(a){var i=a[1];return{host:i,port:pt(r.substr(i.length+1))}}var o=r.split(":"),u=(0,d.default)(o,2),s=u[0],c=u[1];return{host:s,port:pt(c)}}function pt(e){if(!e)return null;var t=Number(e);return isNaN(t)?null:t}function mt(){function t(){var e=document.createElement("p"),t=e.style;e.innerText="Running in emulator mode. Do not use with production credentials.",t.position="fixed",t.width="100%",t.backgroundColor="#ffffff",t.border=".1em solid #000000",t.color="#b50000",t.bottom="0px",t.left="0px",t.margin="0px",t.zIndex="10000",t.textAlign="center",e.classList.add("firebase-emulator-warning"),document.body.appendChild(e)}"undefined"!==typeof console&&"function"===typeof console.info&&e("info","WARNING: You are using the Auth Emulator, which is intended for local testing only.  Do not use with production credentials."," at node_modules/@firebase/auth/dist/esm2017/index-90ebcfae.js:2755"),"undefined"!==typeof window&&"undefined"!==typeof document&&("loading"===document.readyState?window.addEventListener("DOMContentLoaded",t):t())}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var vt=function(){function e(t,n){(0,h.default)(this,e),this.providerId=t,this.signInMethod=n}return(0,p.default)(e,[{key:"toJSON",value:function(){return V("not implemented")}},{key:"_getIdTokenResponse",value:function(e){return V("not implemented")}},{key:"_linkToIdToken",value:function(e,t){return V("not implemented")}},{key:"_getReauthenticationResolver",value:function(e){return V("not implemented")}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function gt(e,t){return _t.apply(this,arguments)}function _t(){return _t=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",ae(t,"POST","/v1/accounts:resetPassword",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),_t.apply(this,arguments)}function yt(e,t){return bt.apply(this,arguments)}function bt(){return bt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",ae(t,"POST","/v1/accounts:update",n));case 1:case"end":return e.stop()}}),e)}))),bt.apply(this,arguments)}function wt(e,t){return kt.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function kt(){return kt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",ae(t,"POST","/v1/accounts:update",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),kt.apply(this,arguments)}function It(e,t){return xt.apply(this,arguments)}function xt(){return xt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",se(t,"POST","/v1/accounts:signInWithPassword",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),xt.apply(this,arguments)}function Rt(e,t){return At.apply(this,arguments)}function At(){return At=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",ae(t,"POST","/v1/accounts:sendOobCode",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),At.apply(this,arguments)}function Et(e,t){return Tt.apply(this,arguments)}function Tt(){return Tt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",Rt(t,n));case 1:case"end":return e.stop()}}),e)}))),Tt.apply(this,arguments)}function St(e,t){return Ot.apply(this,arguments)}function Ot(){return Ot=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",Rt(t,n));case 1:case"end":return e.stop()}}),e)}))),Ot.apply(this,arguments)}function Pt(e,t){return Ct.apply(this,arguments)}function Ct(){return Ct=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",Rt(t,n));case 1:case"end":return e.stop()}}),e)}))),Ct.apply(this,arguments)}function Nt(e,t){return Dt.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Dt(){return Dt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",Rt(t,n));case 1:case"end":return e.stop()}}),e)}))),Dt.apply(this,arguments)}function Mt(e,t){return Lt.apply(this,arguments)}function Lt(){return Lt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",se(t,"POST","/v1/accounts:signInWithEmailLink",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),Lt.apply(this,arguments)}function Ut(e,t){return jt.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function jt(){return jt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",se(t,"POST","/v1/accounts:signInWithEmailLink",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),jt.apply(this,arguments)}t.H=vt;var Ft=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e,r,a){var i,o=arguments.length>3&&void 0!==arguments[3]?arguments[3]:null;return(0,h.default)(this,n),i=t.call(this,"password",a),i._email=e,i._password=r,i._tenantId=o,i}return(0,p.default)(n,[{key:"toJSON",value:function(){return{email:this._email,password:this._password,signInMethod:this.signInMethod,tenantId:this._tenantId}}},{key:"_getIdTokenResponse",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:e.t0=this.signInMethod,e.next="password"===e.t0?3:"emailLink"===e.t0?4:5;break;case 3:return e.abrupt("return",It(t,{returnSecureToken:!0,email:this._email,password:this._password}));case 4:return e.abrupt("return",Mt(t,{email:this._email,oobCode:this._password}));case 5:M(t,"internal-error");case 6:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_linkToIdToken",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:e.t0=this.signInMethod,e.next="password"===e.t0?3:"emailLink"===e.t0?4:5;break;case 3:return e.abrupt("return",yt(t,{idToken:n,returnSecureToken:!0,email:this._email,password:this._password}));case 4:return e.abrupt("return",Ut(t,{idToken:n,email:this._email,oobCode:this._password}));case 5:M(t,"internal-error");case 6:case"end":return e.stop()}}),e,this)})));function t(t,n){return e.apply(this,arguments)}return t}()},{key:"_getReauthenticationResolver",value:function(e){return this._getIdTokenResponse(e)}}],[{key:"_fromEmailAndPassword",value:function(e,t){return new n(e,t,"password")}},{key:"_fromEmailAndCode",value:function(e,t){var r=arguments.length>2&&void 0!==arguments[2]?arguments[2]:null;return new n(e,t,"emailLink",r)}},{key:"fromJSON",value:function(e){var t="string"===typeof e?JSON.parse(e):e;if((null===t||void 0===t?void 0:t.email)&&(null===t||void 0===t?void 0:t.password)){if("password"===t.signInMethod)return this._fromEmailAndPassword(t.email,t.password);if("emailLink"===t.signInMethod)return this._fromEmailAndCode(t.email,t.password,t.tenantId)}return null}}]),n}(vt);
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Bt(e,t){return Vt.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Vt(){return Vt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",se(t,"POST","/v1/accounts:signInWithIdp",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),Vt.apply(this,arguments)}t.I=Ft;var zt="http://localhost",$t=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(){var e;return(0,h.default)(this,n),e=t.apply(this,arguments),e.pendingToken=null,e}return(0,p.default)(n,[{key:"toJSON",value:function(){return{idToken:this.idToken,accessToken:this.accessToken,secret:this.secret,nonce:this.nonce,pendingToken:this.pendingToken,providerId:this.providerId,signInMethod:this.signInMethod}}},{key:"_getIdTokenResponse",value:function(e){var t=this.buildRequest();return Bt(e,t)}},{key:"_linkToIdToken",value:function(e,t){var n=this.buildRequest();return n.idToken=t,Bt(e,n)}},{key:"_getReauthenticationResolver",value:function(e){var t=this.buildRequest();return t.autoCreate=!1,Bt(e,t)}},{key:"buildRequest",value:function(){var e={requestUri:zt,returnSecureToken:!0};if(this.pendingToken)e.pendingToken=this.pendingToken;else{var t={};this.idToken&&(t["id_token"]=this.idToken),this.accessToken&&(t["access_token"]=this.accessToken),this.secret&&(t["oauth_token_secret"]=this.secret),t["providerId"]=this.providerId,this.nonce&&!this.pendingToken&&(t["nonce"]=this.nonce),e.postBody=(0,g.querystring)(t)}return e}}],[{key:"_fromParams",value:function(e){var t=new n(e.providerId,e.signInMethod);return e.idToken||e.accessToken?(e.idToken&&(t.idToken=e.idToken),e.accessToken&&(t.accessToken=e.accessToken),e.nonce&&!e.pendingToken&&(t.nonce=e.nonce),e.pendingToken&&(t.pendingToken=e.pendingToken)):e.oauthToken&&e.oauthTokenSecret?(t.accessToken=e.oauthToken,t.secret=e.oauthTokenSecret):M("argument-error"),t}},{key:"fromJSON",value:function(e){var t="string"===typeof e?JSON.parse(e):e,r=t.providerId,a=t.signInMethod,i=(0,y.__rest)(t,["providerId","signInMethod"]);if(!r||!a)return null;var o=new n(r,a);return o.idToken=i.idToken||void 0,o.accessToken=i.accessToken||void 0,o.secret=i.secret,o.nonce=i.nonce,o.pendingToken=i.pendingToken||null,o}}]),n}(vt);function Wt(e,t){return Ht.apply(this,arguments)}function Ht(){return Ht=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",ae(t,"POST","/v1/accounts:sendVerificationCode",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),Ht.apply(this,arguments)}function Gt(e,t){return qt.apply(this,arguments)}function qt(){return qt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",se(t,"POST","/v1/accounts:signInWithPhoneNumber",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),qt.apply(this,arguments)}function Kt(e,t){return Jt.apply(this,arguments)}function Jt(){return Jt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,se(t,"POST","/v1/accounts:signInWithPhoneNumber",re(t,n));case 2:if(r=e.sent,!r.temporaryProof){e.next=5;break}throw fe(t,"account-exists-with-different-credential",r);case 5:return e.abrupt("return",r);case 6:case"end":return e.stop()}}),e)}))),Jt.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
t.J=$t;var Yt=(0,v.default)({},"USER_NOT_FOUND","user-not-found");function Xt(e,t){return Zt.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Zt(){return Zt=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=Object.assign(Object.assign({},n),{operation:"REAUTH"}),e.abrupt("return",se(t,"POST","/v1/accounts:signInWithPhoneNumber",re(t,r),Yt));case 2:case"end":return e.stop()}}),e)}))),Zt.apply(this,arguments)}var Qt=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e){var r;return(0,h.default)(this,n),r=t.call(this,"phone","phone"),r.params=e,r}return(0,p.default)(n,[{key:"_getIdTokenResponse",value:function(e){return Gt(e,this._makeVerificationRequest())}},{key:"_linkToIdToken",value:function(e,t){return Kt(e,Object.assign({idToken:t},this._makeVerificationRequest()))}},{key:"_getReauthenticationResolver",value:function(e){return Xt(e,this._makeVerificationRequest())}},{key:"_makeVerificationRequest",value:function(){var e=this.params,t=e.temporaryProof,n=e.phoneNumber,r=e.verificationId,a=e.verificationCode;return t&&n?{temporaryProof:t,phoneNumber:n}:{sessionInfo:r,code:a}}},{key:"toJSON",value:function(){var e={providerId:this.providerId};return this.params.phoneNumber&&(e.phoneNumber=this.params.phoneNumber),this.params.temporaryProof&&(e.temporaryProof=this.params.temporaryProof),this.params.verificationCode&&(e.verificationCode=this.params.verificationCode),this.params.verificationId&&(e.verificationId=this.params.verificationId),e}}],[{key:"_fromVerification",value:function(e,t){return new n({verificationId:e,verificationCode:t})}},{key:"_fromTokenResponse",value:function(e,t){return new n({phoneNumber:e,temporaryProof:t})}},{key:"fromJSON",value:function(e){"string"===typeof e&&(e=JSON.parse(e));var t=e,r=t.verificationId,a=t.verificationCode,i=t.phoneNumber,o=t.temporaryProof;return a||r||i||o?new n({verificationId:r,verificationCode:a,phoneNumber:i,temporaryProof:o}):null}}]),n}(vt);
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function en(e){switch(e){case"recoverEmail":return"RECOVER_EMAIL";case"resetPassword":return"PASSWORD_RESET";case"signIn":return"EMAIL_SIGNIN";case"verifyEmail":return"VERIFY_EMAIL";case"verifyAndChangeEmail":return"VERIFY_AND_CHANGE_EMAIL";case"revertSecondFactorAddition":return"REVERT_SECOND_FACTOR_ADDITION";default:return null}}function tn(e){var t=(0,g.querystringDecode)((0,g.extractQuerystring)(e))["link"],n=t?(0,g.querystringDecode)((0,g.extractQuerystring)(t))["deep_link_id"]:null,r=(0,g.querystringDecode)((0,g.extractQuerystring)(e))["deep_link_id"],a=r?(0,g.querystringDecode)((0,g.extractQuerystring)(r))["link"]:null;return a||r||n||t||e}t.K=Qt;var nn=function(){function e(t){var n,r,a,i,o,u;(0,h.default)(this,e);var s=(0,g.querystringDecode)((0,g.extractQuerystring)(t)),c=null!==(n=s["apiKey"])&&void 0!==n?n:null,l=null!==(r=s["oobCode"])&&void 0!==r?r:null,d=en(null!==(a=s["mode"])&&void 0!==a?a:null);B(c&&l&&d,"argument-error"),this.apiKey=c,this.operation=d,this.code=l,this.continueUrl=null!==(i=s["continueUrl"])&&void 0!==i?i:null,this.languageCode=null!==(o=s["languageCode"])&&void 0!==o?o:null,this.tenantId=null!==(u=s["tenantId"])&&void 0!==u?u:null}return(0,p.default)(e,null,[{key:"parseLink",value:function(t){var n=tn(t);try{return new e(n)}catch(r){return null}}}]),e}();function rn(e){return nn.parseLink(e)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.ad=nn;var an=function(){function e(){(0,h.default)(this,e),this.providerId=e.PROVIDER_ID}return(0,p.default)(e,null,[{key:"credential",value:function(e,t){return Ft._fromEmailAndPassword(e,t)}},{key:"credentialWithLink",value:function(e,t){var n=nn.parseLink(t);return B(n,"argument-error"),Ft._fromEmailAndCode(e,n.code,n.tenantId)}}]),e}();t.M=an,an.PROVIDER_ID="password",an.EMAIL_PASSWORD_SIGN_IN_METHOD="password",an.EMAIL_LINK_SIGN_IN_METHOD="emailLink";
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
var on=function(){function e(t){(0,h.default)(this,e),this.providerId=t,this.defaultLanguageCode=null,this.customParameters={}}return(0,p.default)(e,[{key:"setDefaultLanguage",value:function(e){this.defaultLanguageCode=e}},{key:"setCustomParameters",value:function(e){return this.customParameters=e,this}},{key:"getCustomParameters",value:function(){return this.customParameters}}]),e}(),un=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(){var e;return(0,h.default)(this,n),e=t.apply(this,arguments),e.scopes=[],e}return(0,p.default)(n,[{key:"addScope",value:function(e){return this.scopes.includes(e)||this.scopes.push(e),this}},{key:"getScopes",value:function(){return(0,m.default)(this.scopes)}}]),n}(on),sn=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(){return(0,h.default)(this,n),t.apply(this,arguments)}return(0,p.default)(n,[{key:"credential",value:function(e){return this._credential(Object.assign(Object.assign({},e),{nonce:e.rawNonce}))}},{key:"_credential",value:function(e){return B(e.idToken||e.accessToken,"argument-error"),$t._fromParams(Object.assign(Object.assign({},e),{providerId:this.providerId,signInMethod:this.providerId}))}}],[{key:"credentialFromJSON",value:function(e){var t="string"===typeof e?JSON.parse(e):e;return B("providerId"in t&&"signInMethod"in t,"argument-error"),$t._fromParams(t)}},{key:"credentialFromResult",value:function(e){return n.oauthCredentialFromTaggedObject(e)}},{key:"credentialFromError",value:function(e){return n.oauthCredentialFromTaggedObject(e.customData||{})}},{key:"oauthCredentialFromTaggedObject",value:function(e){var t=e._tokenResponse;if(!t)return null;var r=t.oauthIdToken,a=t.oauthAccessToken,i=t.oauthTokenSecret,o=t.pendingToken,u=t.nonce,s=t.providerId;if(!a&&!i&&!r&&!o)return null;if(!s)return null;try{return new n(s)._credential({idToken:r,accessToken:a,nonce:u,pendingToken:o})}catch(c){return null}}}]),n}(un);
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
t.U=sn;var cn=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(){return(0,h.default)(this,n),t.call(this,"facebook.com")}return(0,p.default)(n,null,[{key:"credential",value:function(e){return $t._fromParams({providerId:n.PROVIDER_ID,signInMethod:n.FACEBOOK_SIGN_IN_METHOD,accessToken:e})}},{key:"credentialFromResult",value:function(e){return n.credentialFromTaggedObject(e)}},{key:"credentialFromError",value:function(e){return n.credentialFromTaggedObject(e.customData||{})}},{key:"credentialFromTaggedObject",value:function(e){var t=e._tokenResponse;if(!t||!("oauthAccessToken"in t))return null;if(!t.oauthAccessToken)return null;try{return n.credential(t.oauthAccessToken)}catch(r){return null}}}]),n}(un);t.N=cn,cn.FACEBOOK_SIGN_IN_METHOD="facebook.com",cn.PROVIDER_ID="facebook.com";
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
var ln=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(){var e;return(0,h.default)(this,n),e=t.call(this,"google.com"),e.addScope("profile"),e}return(0,p.default)(n,null,[{key:"credential",value:function(e,t){return $t._fromParams({providerId:n.PROVIDER_ID,signInMethod:n.GOOGLE_SIGN_IN_METHOD,idToken:e,accessToken:t})}},{key:"credentialFromResult",value:function(e){return n.credentialFromTaggedObject(e)}},{key:"credentialFromError",value:function(e){return n.credentialFromTaggedObject(e.customData||{})}},{key:"credentialFromTaggedObject",value:function(e){var t=e._tokenResponse;if(!t)return null;var r=t.oauthIdToken,a=t.oauthAccessToken;if(!r&&!a)return null;try{return n.credential(r,a)}catch(i){return null}}}]),n}(un);t.Q=ln,ln.GOOGLE_SIGN_IN_METHOD="google.com",ln.PROVIDER_ID="google.com";
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
var dn=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(){return(0,h.default)(this,n),t.call(this,"github.com")}return(0,p.default)(n,null,[{key:"credential",value:function(e){return $t._fromParams({providerId:n.PROVIDER_ID,signInMethod:n.GITHUB_SIGN_IN_METHOD,accessToken:e})}},{key:"credentialFromResult",value:function(e){return n.credentialFromTaggedObject(e)}},{key:"credentialFromError",value:function(e){return n.credentialFromTaggedObject(e.customData||{})}},{key:"credentialFromTaggedObject",value:function(e){var t=e._tokenResponse;if(!t||!("oauthAccessToken"in t))return null;if(!t.oauthAccessToken)return null;try{return n.credential(t.oauthAccessToken)}catch(r){return null}}}]),n}(un);t.T=dn,dn.GITHUB_SIGN_IN_METHOD="github.com",dn.PROVIDER_ID="github.com";
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
var fn="http://localhost",hn=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e,r){var a;return(0,h.default)(this,n),a=t.call(this,e,e),a.pendingToken=r,a}return(0,p.default)(n,[{key:"_getIdTokenResponse",value:function(e){var t=this.buildRequest();return Bt(e,t)}},{key:"_linkToIdToken",value:function(e,t){var n=this.buildRequest();return n.idToken=t,Bt(e,n)}},{key:"_getReauthenticationResolver",value:function(e){var t=this.buildRequest();return t.autoCreate=!1,Bt(e,t)}},{key:"toJSON",value:function(){return{signInMethod:this.signInMethod,providerId:this.providerId,pendingToken:this.pendingToken}}},{key:"buildRequest",value:function(){return{requestUri:fn,returnSecureToken:!0,pendingToken:this.pendingToken}}}],[{key:"fromJSON",value:function(e){var t="string"===typeof e?JSON.parse(e):e,r=t.providerId,a=t.signInMethod,i=t.pendingToken;return r&&a&&i&&r===a?new n(r,i):null}},{key:"_create",value:function(e,t){return new n(e,t)}}]),n}(vt);
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
t.aL=hn;var pn="saml.",mn=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e){return(0,h.default)(this,n),B(e.startsWith(pn),"argument-error"),t.call(this,e)}return(0,p.default)(n,null,[{key:"credentialFromResult",value:function(e){return n.samlCredentialFromTaggedObject(e)}},{key:"credentialFromError",value:function(e){return n.samlCredentialFromTaggedObject(e.customData||{})}},{key:"credentialFromJSON",value:function(e){var t=hn.fromJSON(e);return B(t,"argument-error"),t}},{key:"samlCredentialFromTaggedObject",value:function(e){var t=e._tokenResponse;if(!t)return null;var n=t.pendingToken,r=t.providerId;if(!n||!r)return null;try{return hn._create(r,n)}catch(a){return null}}}]),n}(on);
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
t.V=mn;var vn=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(){return(0,h.default)(this,n),t.call(this,"twitter.com")}return(0,p.default)(n,null,[{key:"credential",value:function(e,t){return $t._fromParams({providerId:n.PROVIDER_ID,signInMethod:n.TWITTER_SIGN_IN_METHOD,oauthToken:e,oauthTokenSecret:t})}},{key:"credentialFromResult",value:function(e){return n.credentialFromTaggedObject(e)}},{key:"credentialFromError",value:function(e){return n.credentialFromTaggedObject(e.customData||{})}},{key:"credentialFromTaggedObject",value:function(e){var t=e._tokenResponse;if(!t)return null;var r=t.oauthAccessToken,a=t.oauthTokenSecret;if(!r||!a)return null;try{return n.credential(r,a)}catch(i){return null}}}]),n}(un);
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function gn(e,t){return _n.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function _n(){return _n=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",se(t,"POST","/v1/accounts:signUp",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),_n.apply(this,arguments)}t.W=vn,vn.TWITTER_SIGN_IN_METHOD="twitter.com",vn.PROVIDER_ID="twitter.com";var yn=function(){function e(t){(0,h.default)(this,e),this.user=t.user,this.providerId=t.providerId,this._tokenResponse=t._tokenResponse,this.operationType=t.operationType}return(0,p.default)(e,null,[{key:"_fromIdTokenResponse",value:function(){var t=(0,f.default)(regeneratorRuntime.mark((function t(n,r,a){var i,o,u,s,c=arguments;return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:return i=c.length>3&&void 0!==c[3]&&c[3],t.next=3,Ve._fromIdTokenResponse(n,a,i);case 3:return o=t.sent,u=bn(a),s=new e({user:o,providerId:u,_tokenResponse:a,operationType:r}),t.abrupt("return",s);case 7:case"end":return t.stop()}}),t)})));function n(e,n,r){return t.apply(this,arguments)}return n}()},{key:"_forOperation",value:function(){var t=(0,f.default)(regeneratorRuntime.mark((function t(n,r,a){var i;return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:return t.next=2,n._updateTokensIfNecessary(a,!0);case 2:return i=bn(a),t.abrupt("return",new e({user:n,providerId:i,_tokenResponse:a,operationType:r}));case 4:case"end":return t.stop()}}),t)})));function n(e,n,r){return t.apply(this,arguments)}return n}()}]),e}();function bn(e){return e.providerId?e.providerId:"phoneNumber"in e?"phone":null}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function wn(e){return kn.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function kn(){return kn=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r,a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=ct(t),e.next=3,r._initializationPromise;case 3:if(!(null===(n=r.currentUser)||void 0===n?void 0:n.isAnonymous)){e.next=5;break}return e.abrupt("return",new yn({user:r.currentUser,providerId:null,operationType:"signIn"}));case 5:return e.next=7,gn(r,{returnSecureToken:!0});case 7:return a=e.sent,e.next=10,yn._fromIdTokenResponse(r,"signIn",a,!0);case 10:return i=e.sent,e.next=13,r._updateCurrentUser(i.user);case 13:return e.abrupt("return",i);case 14:case"end":return e.stop()}}),e)}))),kn.apply(this,arguments)}var In=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e,r,a,i){var u,s;return(0,h.default)(this,n),u=t.call(this,r.code,r.message),u.operationType=a,u.user=i,Object.setPrototypeOf((0,o.default)(u),n.prototype),u.customData={appName:e.name,tenantId:null!==(s=e.tenantId)&&void 0!==s?s:void 0,_serverResponse:r.customData._serverResponse,operationType:a},u}return(0,p.default)(n,null,[{key:"_fromErrorAndOperation",value:function(e,t,r,a){return new n(e,t,r,a)}}]),n}(g.FirebaseError);function xn(e,t,n,r){var a="reauthenticate"===t?n._getReauthenticationResolver(e):n._getIdTokenResponse(e);return a.catch((function(n){if(n.code==="auth/".concat("multi-factor-auth-required"))throw In._fromErrorAndOperation(e,n,t,r);throw n}))}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Rn(e){return new Set(e.map((function(e){var t=e.providerId;return t})).filter((function(e){return!!e})))}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function An(e,t){return En.apply(this,arguments)}function En(){return En=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=(0,g.getModularInstance)(t),e.next=3,On(!0,r,n);case 3:return e.t0=me,e.t1=r.auth,e.next=7,r.getIdToken();case 7:return e.t2=e.sent,e.t3=[n],e.t4={idToken:e.t2,deleteProvider:e.t3},e.next=12,(0,e.t0)(e.t1,e.t4);case 12:return a=e.sent,i=a.providerUserInfo,o=Rn(i||[]),r.providerData=r.providerData.filter((function(e){return o.has(e.providerId)})),o.has("phone")||(r.phoneNumber=null),e.next=19,r.auth._persistUserIfCurrent(r);case 19:return e.abrupt("return",r);case 20:case"end":return e.stop()}}),e)}))),En.apply(this,arguments)}function Tn(e,t){return Sn.apply(this,arguments)}function Sn(){return Sn=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=i.length>2&&void 0!==i[2]&&i[2],e.t0=Ae,e.t1=t,e.t2=n,e.t3=t.auth,e.next=7,t.getIdToken();case 7:return e.t4=e.sent,e.t5=e.t2._linkToIdToken.call(e.t2,e.t3,e.t4),e.t6=r,e.next=12,(0,e.t0)(e.t1,e.t5,e.t6);case 12:return a=e.sent,e.abrupt("return",yn._forOperation(t,"link",a));case 14:case"end":return e.stop()}}),e)}))),Sn.apply(this,arguments)}function On(e,t,n){return Pn.apply(this,arguments)}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Pn(){return Pn=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,Pe(n);case 2:a=Rn(n.providerData),i=!1===t?"provider-already-linked":"no-such-provider",B(a.has(r)===t,n.auth,i);case 5:case"end":return e.stop()}}),e)}))),Pn.apply(this,arguments)}function Cn(e,t){return Nn.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Nn(){return Nn=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o,u,s,c,l=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=l.length>2&&void 0!==l[2]&&l[2],i=t.auth,o="reauthenticate",e.prev=3,e.next=6,Ae(t,xn(i,o,n,t),r);case 6:return u=e.sent,B(u.idToken,i,"internal-error"),s=xe(u.idToken),B(s,i,"internal-error"),c=s.sub,B(t.uid===c,i,"user-mismatch"),e.abrupt("return",yn._forOperation(t,o,u));case 15:throw e.prev=15,e.t0=e["catch"](3),(null===(a=e.t0)||void 0===a?void 0:a.code)==="auth/".concat("user-not-found")&&M(i,"user-mismatch"),e.t0;case 19:case"end":return e.stop()}}),e,null,[[3,15]])}))),Nn.apply(this,arguments)}function Dn(e,t){return Mn.apply(this,arguments)}function Mn(){return Mn=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o,u=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=u.length>2&&void 0!==u[2]&&u[2],a="signIn",e.next=4,xn(t,a,n);case 4:return i=e.sent,e.next=7,yn._fromIdTokenResponse(t,a,i);case 7:if(o=e.sent,r){e.next=11;break}return e.next=11,t._updateCurrentUser(o.user);case 11:return e.abrupt("return",o);case 12:case"end":return e.stop()}}),e)}))),Mn.apply(this,arguments)}function Ln(e,t){return Un.apply(this,arguments)}function Un(){return Un=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",Dn(ct(t),n));case 1:case"end":return e.stop()}}),e)}))),Un.apply(this,arguments)}function jn(e,t){return Fn.apply(this,arguments)}function Fn(){return Fn=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=(0,g.getModularInstance)(t),e.next=3,On(!1,r,n.providerId);case 3:return e.abrupt("return",Tn(r,n));case 4:case"end":return e.stop()}}),e)}))),Fn.apply(this,arguments)}function Bn(e,t){return Vn.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Vn(){return Vn=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",Cn((0,g.getModularInstance)(t),n));case 1:case"end":return e.stop()}}),e)}))),Vn.apply(this,arguments)}function zn(e,t){return $n.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function $n(){return $n=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",se(t,"POST","/v1/accounts:signInWithCustomToken",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),$n.apply(this,arguments)}function Wn(e,t){return Hn.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Hn(){return Hn=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=ct(t),e.next=3,zn(r,{token:n,returnSecureToken:!0});case 3:return a=e.sent,e.next=6,yn._fromIdTokenResponse(r,"signIn",a);case 6:return i=e.sent,e.next=9,r._updateCurrentUser(i.user);case 9:return e.abrupt("return",i);case 10:case"end":return e.stop()}}),e)}))),Hn.apply(this,arguments)}var Gn=function(){function e(t,n){(0,h.default)(this,e),this.factorId=t,this.uid=n.mfaEnrollmentId,this.enrollmentTime=new Date(n.enrolledAt).toUTCString(),this.displayName=n.displayName}return(0,p.default)(e,null,[{key:"_fromServerResponse",value:function(e,t){return"phoneInfo"in t?qn._fromServerResponse(e,t):M(e,"internal-error")}}]),e}(),qn=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e){var r;return(0,h.default)(this,n),r=t.call(this,"phone",e),r.phoneNumber=e.phoneInfo,r}return(0,p.default)(n,null,[{key:"_fromServerResponse",value:function(e,t){return new n(t)}}]),n}(Gn);
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function Kn(e,t,n){var r;B((null===(r=n.url)||void 0===r?void 0:r.length)>0,e,"invalid-continue-uri"),B("undefined"===typeof n.dynamicLinkDomain||n.dynamicLinkDomain.length>0,e,"invalid-dynamic-link-domain"),t.continueUrl=n.url,t.dynamicLinkDomain=n.dynamicLinkDomain,t.canHandleCodeInApp=n.handleCodeInApp,n.iOS&&(B(n.iOS.bundleId.length>0,e,"missing-ios-bundle-id"),t.iOSBundleId=n.iOS.bundleId),n.android&&(B(n.android.packageName.length>0,e,"missing-android-pkg-name"),t.androidInstallApp=n.android.installApp,t.androidMinimumVersionCode=n.android.minimumVersion,t.androidPackageName=n.android.packageName)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Jn(e,t,n){return Yn.apply(this,arguments)}function Yn(){return Yn=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=(0,g.getModularInstance)(t),i={requestType:"PASSWORD_RESET",email:n},r&&Kn(a,i,r),e.next=5,St(a,i);case 5:case"end":return e.stop()}}),e)}))),Yn.apply(this,arguments)}function Xn(e,t,n){return Zn.apply(this,arguments)}function Zn(){return Zn=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,gt((0,g.getModularInstance)(t),{oobCode:n,newPassword:r});case 2:case"end":return e.stop()}}),e)}))),Zn.apply(this,arguments)}function Qn(e,t){return er.apply(this,arguments)}function er(){return er=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,wt((0,g.getModularInstance)(t),{oobCode:n});case 2:case"end":return e.stop()}}),e)}))),er.apply(this,arguments)}function tr(e,t){return nr.apply(this,arguments)}function nr(){return nr=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=(0,g.getModularInstance)(t),e.next=3,gt(r,{oobCode:n});case 3:a=e.sent,i=a.requestType,B(i,r,"internal-error"),e.t0=i,e.next="EMAIL_SIGNIN"===e.t0?9:"VERIFY_AND_CHANGE_EMAIL"===e.t0?10:"REVERT_SECOND_FACTOR_ADDITION"===e.t0?12:13;break;case 9:return e.abrupt("break",14);case 10:return B(a.newEmail,r,"internal-error"),e.abrupt("break",14);case 12:B(a.mfaInfo,r,"internal-error");case 13:B(a.email,r,"internal-error");case 14:return o=null,a.mfaInfo&&(o=Gn._fromServerResponse(ct(r),a.mfaInfo)),e.abrupt("return",{data:{email:("VERIFY_AND_CHANGE_EMAIL"===a.requestType?a.newEmail:a.email)||null,previousEmail:("VERIFY_AND_CHANGE_EMAIL"===a.requestType?a.email:a.newEmail)||null,multiFactorInfo:o},operation:i});case 17:case"end":return e.stop()}}),e)}))),nr.apply(this,arguments)}function rr(e,t){return ar.apply(this,arguments)}function ar(){return ar=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,tr((0,g.getModularInstance)(t),n);case 2:return r=e.sent,a=r.data,e.abrupt("return",a.email);case 5:case"end":return e.stop()}}),e)}))),ar.apply(this,arguments)}function ir(e,t,n){return or.apply(this,arguments)}function or(){return or=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=ct(t),e.next=3,gn(a,{returnSecureToken:!0,email:n,password:r});case 3:return i=e.sent,e.next=6,yn._fromIdTokenResponse(a,"signIn",i);case 6:return o=e.sent,e.next=9,a._updateCurrentUser(o.user);case 9:return e.abrupt("return",o);case 10:case"end":return e.stop()}}),e)}))),or.apply(this,arguments)}function ur(e,t,n){return Ln((0,g.getModularInstance)(e),an.credential(t,n))}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function sr(e,t,n){return cr.apply(this,arguments)}function cr(){return cr=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=(0,g.getModularInstance)(t),i={requestType:"EMAIL_SIGNIN",email:n},B(r.handleCodeInApp,a,"argument-error"),r&&Kn(a,i,r),e.next=6,Pt(a,i);case 6:case"end":return e.stop()}}),e)}))),cr.apply(this,arguments)}function lr(e,t){var n=nn.parseLink(t);return"EMAIL_SIGNIN"===(null===n||void 0===n?void 0:n.operation)}function dr(e,t,n){return fr.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function fr(){return fr=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=(0,g.getModularInstance)(t),i=an.credentialWithLink(n,r||q()),B(i._tenantId===(a.tenantId||null),a,"tenant-id-mismatch"),e.abrupt("return",Ln(a,i));case 4:case"end":return e.stop()}}),e)}))),fr.apply(this,arguments)}function hr(e,t){return pr.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function pr(){return pr=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",ae(t,"POST","/v1/accounts:createAuthUri",re(t,n)));case 1:case"end":return e.stop()}}),e)}))),pr.apply(this,arguments)}function mr(e,t){return vr.apply(this,arguments)}function vr(){return vr=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=K()?q():"http://localhost",a={identifier:n,continueUri:r},e.next=4,hr((0,g.getModularInstance)(t),a);case 4:return i=e.sent,o=i.signinMethods,e.abrupt("return",o||[]);case 7:case"end":return e.stop()}}),e)}))),vr.apply(this,arguments)}function gr(e,t){return _r.apply(this,arguments)}function _r(){return _r=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o,u;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=(0,g.getModularInstance)(t),e.next=3,t.getIdToken();case 3:return a=e.sent,i={requestType:"VERIFY_EMAIL",idToken:a},n&&Kn(r.auth,i,n),e.next=8,Et(r.auth,i);case 8:if(o=e.sent,u=o.email,u===t.email){e.next=13;break}return e.next=13,t.reload();case 13:case"end":return e.stop()}}),e)}))),_r.apply(this,arguments)}function yr(e,t,n){return br.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function br(){return br=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o,u,s;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=(0,g.getModularInstance)(t),e.next=3,t.getIdToken();case 3:return i=e.sent,o={requestType:"VERIFY_AND_CHANGE_EMAIL",idToken:i,newEmail:n},r&&Kn(a.auth,o,r),e.next=8,Nt(a.auth,o);case 8:if(u=e.sent,s=u.email,s===t.email){e.next=13;break}return e.next=13,t.reload();case 13:case"end":return e.stop()}}),e)}))),br.apply(this,arguments)}function wr(e,t){return kr.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function kr(){return kr=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",ae(t,"POST","/v1/accounts:update",n));case 1:case"end":return e.stop()}}),e)}))),kr.apply(this,arguments)}function Ir(e,t){return xr.apply(this,arguments)}function xr(){return xr=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o,u,s,c;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(r=n.displayName,a=n.photoURL,void 0!==r||void 0!==a){e.next=3;break}return e.abrupt("return");case 3:return i=(0,g.getModularInstance)(t),e.next=6,i.getIdToken();case 6:return o=e.sent,u={idToken:o,displayName:r,photoUrl:a,returnSecureToken:!0},e.next=10,Ae(i,wr(i.auth,u));case 10:return s=e.sent,i.displayName=s.displayName||null,i.photoURL=s.photoUrl||null,c=i.providerData.find((function(e){var t=e.providerId;return"password"===t})),c&&(c.displayName=i.displayName,c.photoURL=i.photoURL),e.next=17,i._updateTokensIfNecessary(s);case 17:case"end":return e.stop()}}),e)}))),xr.apply(this,arguments)}function Rr(e,t){return Er((0,g.getModularInstance)(e),t,null)}function Ar(e,t){return Er((0,g.getModularInstance)(e),null,t)}function Er(e,t,n){return Tr.apply(this,arguments)}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Tr(){return Tr=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o,u;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=t.auth,e.next=3,t.getIdToken();case 3:return i=e.sent,o={idToken:i,returnSecureToken:!0},n&&(o.email=n),r&&(o.password=r),e.next=9,Ae(t,yt(a,o));case 9:return u=e.sent,e.next=12,t._updateTokensIfNecessary(u,!0);case 12:case"end":return e.stop()}}),e)}))),Tr.apply(this,arguments)}function Sr(e){var t,n;if(!e)return null;var r=e.providerId,a=e.rawUserInfo?JSON.parse(e.rawUserInfo):{},i=e.isNewUser||"identitytoolkit#SignupNewUserResponse"===e.kind;if(!r&&(null===e||void 0===e?void 0:e.idToken)){var o=null===(n=null===(t=xe(e.idToken))||void 0===t?void 0:t.firebase)||void 0===n?void 0:n["sign_in_provider"];if(o){var u="anonymous"!==o&&"custom"!==o?o:null;return new Or(i,u)}}if(!r)return null;switch(r){case"facebook.com":return new Cr(i,a);case"github.com":return new Nr(i,a);case"google.com":return new Dr(i,a);case"twitter.com":return new Mr(i,a,e.screenName||null);case"custom":case"anonymous":return new Or(i,null);default:return new Or(i,r,a)}}var Or=function e(t,n){var r=arguments.length>2&&void 0!==arguments[2]?arguments[2]:{};(0,h.default)(this,e),this.isNewUser=t,this.providerId=n,this.profile=r},Pr=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e,r,a,i){var o;return(0,h.default)(this,n),o=t.call(this,e,r,a),o.username=i,o}return n}(Or),Cr=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e,r){return(0,h.default)(this,n),t.call(this,e,"facebook.com",r)}return n}(Or),Nr=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e,r){return(0,h.default)(this,n),t.call(this,e,"github.com",r,"string"===typeof(null===r||void 0===r?void 0:r.login)?null===r||void 0===r?void 0:r.login:null)}return n}(Pr),Dr=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e,r){return(0,h.default)(this,n),t.call(this,e,"google.com",r)}return n}(Or),Mr=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e,r,a){return(0,h.default)(this,n),t.call(this,e,"twitter.com",r,a)}return n}(Pr);function Lr(e){var t=e.user,n=e._tokenResponse;return t.isAnonymous&&!n?{providerId:null,isNewUser:!1,profile:null}:Sr(n)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Ur(e,t){return(0,g.getModularInstance)(e).setPersistence(t)}function jr(e,t,n,r){return(0,g.getModularInstance)(e).onIdTokenChanged(t,n,r)}function Fr(e,t,n){return(0,g.getModularInstance)(e).beforeAuthStateChanged(t,n)}function Br(e,t,n,r){return(0,g.getModularInstance)(e).onAuthStateChanged(t,n,r)}function Vr(e){(0,g.getModularInstance)(e).useDeviceLanguage()}function zr(e,t){return(0,g.getModularInstance)(e).updateCurrentUser(t)}function $r(e){return(0,g.getModularInstance)(e).signOut()}function Wr(e){return Hr.apply(this,arguments)}function Hr(){return Hr=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",(0,g.getModularInstance)(t).delete());case 1:case"end":return e.stop()}}),e)}))),Hr.apply(this,arguments)}var Gr=function(){function e(t,n){(0,h.default)(this,e),this.type=t,this.credential=n}return(0,p.default)(e,[{key:"toJSON",value:function(){var e="enroll"===this.type?"idToken":"pendingCredential";return{multiFactorSession:(0,v.default)({},e,this.credential)}}}],[{key:"_fromIdtoken",value:function(t){return new e("enroll",t)}},{key:"_fromMfaPendingCredential",value:function(t){return new e("signin",t)}},{key:"fromJSON",value:function(t){var n,r;if(null===t||void 0===t?void 0:t.multiFactorSession){if(null===(n=t.multiFactorSession)||void 0===n?void 0:n.pendingCredential)return e._fromMfaPendingCredential(t.multiFactorSession.pendingCredential);if(null===(r=t.multiFactorSession)||void 0===r?void 0:r.idToken)return e._fromIdtoken(t.multiFactorSession.idToken)}return null}}]),e}(),qr=function(){function e(t,n,r){(0,h.default)(this,e),this.session=t,this.hints=n,this.signInResolver=r}return(0,p.default)(e,[{key:"resolveSignIn",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=t,e.abrupt("return",this.signInResolver(n));case 2:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()}],[{key:"_fromError",value:function(t,n){var r=ct(t),a=n.customData._serverResponse,i=(a.mfaInfo||[]).map((function(e){return Gn._fromServerResponse(r,e)}));B(a.mfaPendingCredential,r,"internal-error");var o=Gr._fromMfaPendingCredential(a.mfaPendingCredential);return new e(o,i,function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var i,u,s;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,t._process(r,o);case 2:i=e.sent,delete a.mfaInfo,delete a.mfaPendingCredential,u=Object.assign(Object.assign({},a),{idToken:i.idToken,refreshToken:i.refreshToken}),e.t0=n.operationType,e.next="signIn"===e.t0?9:"reauthenticate"===e.t0?15:17;break;case 9:return e.next=11,yn._fromIdTokenResponse(r,n.operationType,u);case 11:return s=e.sent,e.next=14,r._updateCurrentUser(s.user);case 14:return e.abrupt("return",s);case 15:return B(n.user,r,"internal-error"),e.abrupt("return",yn._forOperation(n.user,n.operationType,u));case 17:M(r,"internal-error");case 18:case"end":return e.stop()}}),e)})));return function(t){return e.apply(this,arguments)}}())}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Kr(e,t){var n,r=(0,g.getModularInstance)(e),a=t;return B(t.customData.operationType,r,"argument-error"),B(null===(n=a.customData._serverResponse)||void 0===n?void 0:n.mfaPendingCredential,r,"argument-error"),qr._fromError(r,a)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Jr(e,t){return ae(e,"POST","/v2/accounts/mfaEnrollment:start",re(e,t))}function Yr(e,t){return ae(e,"POST","/v2/accounts/mfaEnrollment:finalize",re(e,t))}function Xr(e,t){return ae(e,"POST","/v2/accounts/mfaEnrollment:withdraw",re(e,t))}var Zr=function(){function e(t){var n=this;(0,h.default)(this,e),this.user=t,this.enrolledFactors=[],t._onReload((function(e){e.mfaInfo&&(n.enrolledFactors=e.mfaInfo.map((function(e){return Gn._fromServerResponse(t.auth,e)})))}))}return(0,p.default)(e,[{key:"getSession",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.t0=Gr,e.next=3,this.user.getIdToken();case 3:return e.t1=e.sent,e.abrupt("return",e.t0._fromIdtoken.call(e.t0,e.t1));case 5:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"enroll",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=t,e.next=3,this.getSession();case 3:return a=e.sent,e.next=6,Ae(this.user,r._process(this.user.auth,a,n));case 6:return i=e.sent,e.next=9,this.user._updateTokensIfNecessary(i);case 9:return e.abrupt("return",this.user.reload());case 10:case"end":return e.stop()}}),e,this)})));function t(t,n){return e.apply(this,arguments)}return t}()},{key:"unenroll",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r,a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r="string"===typeof t?t:t.uid,e.next=3,this.user.getIdToken();case 3:return a=e.sent,e.next=6,Ae(this.user,Xr(this.user.auth,{idToken:a,mfaEnrollmentId:r}));case 6:return i=e.sent,this.enrolledFactors=this.enrolledFactors.filter((function(e){var t=e.uid;return t!==r})),e.next=10,this.user._updateTokensIfNecessary(i);case 10:return e.prev=10,e.next=13,this.user.reload();case 13:e.next=19;break;case 15:if(e.prev=15,e.t0=e["catch"](10),(null===(n=e.t0)||void 0===n?void 0:n.code)==="auth/".concat("user-token-expired")){e.next=19;break}throw e.t0;case 19:case"end":return e.stop()}}),e,this,[[10,15]])})));function t(t){return e.apply(this,arguments)}return t}()}],[{key:"_fromUser",value:function(t){return new e(t)}}]),e}(),Qr=new WeakMap;function ea(e){var t=(0,g.getModularInstance)(e);return Qr.has(t)||Qr.set(t,Zr._fromUser(t)),Qr.get(t)}var ta="__sak",na=function(){function e(t,n){(0,h.default)(this,e),this.storageRetriever=t,this.type=n}return(0,p.default)(e,[{key:"_isAvailable",value:function(){try{return this.storage?(this.storage.setItem(ta,"1"),this.storage.removeItem(ta),Promise.resolve(!0)):Promise.resolve(!1)}catch(e){return Promise.resolve(!1)}}},{key:"_set",value:function(e,t){return this.storage.setItem(e,JSON.stringify(t)),Promise.resolve()}},{key:"_get",value:function(e){var t=this.storage.getItem(e);return Promise.resolve(t?JSON.parse(t):null)}},{key:"_remove",value:function(e){return this.storage.removeItem(e),Promise.resolve()}},{key:"storage",get:function(){return this.storageRetriever()}}]),e}();
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function ra(){var e=(0,g.getUA)();return Ke(e)||et(e)}var aa=1e3,ia=10,oa=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(){var e;return(0,h.default)(this,n),e=t.call(this,(function(){return window.localStorage}),"LOCAL"),e.boundEventHandler=function(t,n){return e.onStorageEvent(t,n)},e.listeners={},e.localCache={},e.pollTimer=null,e.safariLocalStorageNotSynced=ra()&&it(),e.fallbackToPolling=at(),e._shouldAllowMigration=!0,e}return(0,p.default)(n,[{key:"forAllChangedKeys",value:function(e){for(var t=0,n=Object.keys(this.listeners);t<n.length;t++){var r=n[t],a=this.storage.getItem(r),i=this.localCache[r];a!==i&&e(r,i,a)}}},{key:"onStorageEvent",value:function(e){var t=this,n=arguments.length>1&&void 0!==arguments[1]&&arguments[1];if(e.key){var r=e.key;if(n?this.detachListener():this.stopPolling(),this.safariLocalStorageNotSynced){var a=this.storage.getItem(r);if(e.newValue!==a)null!==e.newValue?this.storage.setItem(r,e.newValue):this.storage.removeItem(r);else if(this.localCache[r]===e.newValue&&!n)return}var i=function(){var e=t.storage.getItem(r);(n||t.localCache[r]!==e)&&t.notifyListeners(r,e)},o=this.storage.getItem(r);rt()&&o!==e.newValue&&e.newValue!==e.oldValue?setTimeout(i,ia):i()}else this.forAllChangedKeys((function(e,n,r){t.notifyListeners(e,r)}))}},{key:"notifyListeners",value:function(e,t){this.localCache[e]=t;var n=this.listeners[e];if(n)for(var r=0,a=Array.from(n);r<a.length;r++){var i=a[r];i(t?JSON.parse(t):t)}}},{key:"startPolling",value:function(){var e=this;this.stopPolling(),this.pollTimer=setInterval((function(){e.forAllChangedKeys((function(t,n,r){e.onStorageEvent(new StorageEvent("storage",{key:t,oldValue:n,newValue:r}),!0)}))}),aa)}},{key:"stopPolling",value:function(){this.pollTimer&&(clearInterval(this.pollTimer),this.pollTimer=null)}},{key:"attachListener",value:function(){window.addEventListener("storage",this.boundEventHandler)}},{key:"detachListener",value:function(){window.removeEventListener("storage",this.boundEventHandler)}},{key:"_addListener",value:function(e,t){0===Object.keys(this.listeners).length&&(this.fallbackToPolling?this.startPolling():this.attachListener()),this.listeners[e]||(this.listeners[e]=new Set,this.localCache[e]=this.storage.getItem(e)),this.listeners[e].add(t)}},{key:"_removeListener",value:function(e,t){this.listeners[e]&&(this.listeners[e].delete(t),0===this.listeners[e].size&&delete this.listeners[e]),0===Object.keys(this.listeners).length&&(this.detachListener(),this.stopPolling())}},{key:"_set",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,r){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,(0,a.default)((0,i.default)(n.prototype),"_set",this).call(this,t,r);case 2:this.localCache[t]=JSON.stringify(r);case 3:case"end":return e.stop()}}),e,this)})));function t(t,n){return e.apply(this,arguments)}return t}()},{key:"_get",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,(0,a.default)((0,i.default)(n.prototype),"_get",this).call(this,t);case 2:return r=e.sent,this.localCache[t]=JSON.stringify(r),e.abrupt("return",r);case 5:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_remove",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,(0,a.default)((0,i.default)(n.prototype),"_remove",this).call(this,t);case 2:delete this.localCache[t];case 3:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()}]),n}(na);oa.type="LOCAL";var ua=oa;
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.b=ua;var sa=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(){return(0,h.default)(this,n),t.call(this,(function(){return window.sessionStorage}),"SESSION")}return(0,p.default)(n,[{key:"_addListener",value:function(e,t){}},{key:"_removeListener",value:function(e,t){}}]),n}(na);sa.type="SESSION";var ca=sa;
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function la(e){return Promise.all(e.map(function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.prev=0,e.next=3,t;case 3:return n=e.sent,e.abrupt("return",{fulfilled:!0,value:n});case 7:return e.prev=7,e.t0=e["catch"](0),e.abrupt("return",{fulfilled:!1,reason:e.t0});case 10:case"end":return e.stop()}}),e,null,[[0,7]])})));return function(t){return e.apply(this,arguments)}}()))}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.a=ca;var da=function(){function e(t){(0,h.default)(this,e),this.eventTarget=t,this.handlersMap={},this.boundEventHandler=this.handleEvent.bind(this)}return(0,p.default)(e,[{key:"isListeningto",value:function(e){return this.eventTarget===e}},{key:"handleEvent",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r,a,i,o,u,s,c;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(n=t,r=n.data,a=r.eventId,i=r.eventType,o=r.data,u=this.handlersMap[i],null===u||void 0===u?void 0:u.size){e.next=5;break}return e.abrupt("return");case 5:return n.ports[0].postMessage({status:"ack",eventId:a,eventType:i}),s=Array.from(u).map(function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",t(n.origin,o));case 1:case"end":return e.stop()}}),e)})));return function(t){return e.apply(this,arguments)}}()),e.next=9,la(s);case 9:c=e.sent,n.ports[0].postMessage({status:"done",eventId:a,eventType:i,response:c});case 11:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_subscribe",value:function(e,t){0===Object.keys(this.handlersMap).length&&this.eventTarget.addEventListener("message",this.boundEventHandler),this.handlersMap[e]||(this.handlersMap[e]=new Set),this.handlersMap[e].add(t)}},{key:"_unsubscribe",value:function(e,t){this.handlersMap[e]&&t&&this.handlersMap[e].delete(t),t&&0!==this.handlersMap[e].size||delete this.handlersMap[e],0===Object.keys(this.handlersMap).length&&this.eventTarget.removeEventListener("message",this.boundEventHandler)}}],[{key:"_getInstance",value:function(t){var n=this.receivers.find((function(e){return e.isListeningto(t)}));if(n)return n;var r=new e(t);return this.receivers.push(r),r}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function fa(){for(var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:"",t=arguments.length>1&&void 0!==arguments[1]?arguments[1]:10,n="",r=0;r<t;r++)n+=Math.floor(10*Math.random());return e+n}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */da.receivers=[];var ha=function(){function e(t){(0,h.default)(this,e),this.target=t,this.handlers=new Set}return(0,p.default)(e,[{key:"removeMessageHandler",value:function(e){e.messageChannel&&(e.messageChannel.port1.removeEventListener("message",e.onMessage),e.messageChannel.port1.close()),this.handlers.delete(e)}},{key:"_send",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o,u=this,s=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(r=s.length>2&&void 0!==s[2]?s[2]:50,a="undefined"!==typeof MessageChannel?new MessageChannel:null,a){e.next=4;break}throw new Error("connection_unavailable");case 4:return e.abrupt("return",new Promise((function(e,s){var c=fa("",20);a.port1.start();var l=setTimeout((function(){s(new Error("unsupported_event"))}),r);o={messageChannel:a,onMessage:function(t){var n=t;if(n.data.eventId===c)switch(n.data.status){case"ack":clearTimeout(l),i=setTimeout((function(){s(new Error("timeout"))}),3e3);break;case"done":clearTimeout(i),e(n.data.response);break;default:clearTimeout(l),clearTimeout(i),s(new Error("invalid_response"));break}}},u.handlers.add(o),a.port1.addEventListener("message",o.onMessage),u.target.postMessage({eventType:t,eventId:c,data:n},[a.port2])})).finally((function(){o&&u.removeMessageHandler(o)})));case 5:case"end":return e.stop()}}),e)})));function t(t,n){return e.apply(this,arguments)}return t}()}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function pa(){return window}function ma(e){pa().location.href=e}
/**
 * @license
 * Copyright 2020 Google LLC.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function va(){return"undefined"!==typeof pa()["WorkerGlobalScope"]&&"function"===typeof pa()["importScripts"]}function ga(){return _a.apply(this,arguments)}function _a(){return _a=(0,f.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(null===navigator||void 0===navigator?void 0:navigator.serviceWorker){e.next=2;break}return e.abrupt("return",null);case 2:return e.prev=2,e.next=5,navigator.serviceWorker.ready;case 5:return t=e.sent,e.abrupt("return",t.active);case 9:return e.prev=9,e.t0=e["catch"](2),e.abrupt("return",null);case 12:case"end":return e.stop()}}),e,null,[[2,9]])}))),_a.apply(this,arguments)}function ya(){var e;return(null===(e=null===navigator||void 0===navigator?void 0:navigator.serviceWorker)||void 0===e?void 0:e.controller)||null}function ba(){return va()?self:null}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var wa="firebaseLocalStorageDb",ka=1,Ia="firebaseLocalStorage",xa="fbase_key",Ra=function(){function e(t){(0,h.default)(this,e),this.request=t}return(0,p.default)(e,[{key:"toPromise",value:function(){var e=this;return new Promise((function(t,n){e.request.addEventListener("success",(function(){t(e.request.result)})),e.request.addEventListener("error",(function(){n(e.request.error)}))}))}}]),e}();function Aa(e,t){return e.transaction([Ia],t?"readwrite":"readonly").objectStore(Ia)}function Ea(){var e=indexedDB.deleteDatabase(wa);return new Ra(e).toPromise()}function Ta(){var e=indexedDB.open(wa,ka);return new Promise((function(t,n){e.addEventListener("error",(function(){n(e.error)})),e.addEventListener("upgradeneeded",(function(){var t=e.result;try{t.createObjectStore(Ia,{keyPath:xa})}catch(r){n(r)}})),e.addEventListener("success",(0,f.default)(regeneratorRuntime.mark((function n(){var r;return regeneratorRuntime.wrap((function(n){while(1)switch(n.prev=n.next){case 0:if(r=e.result,r.objectStoreNames.contains(Ia)){n.next=12;break}return r.close(),n.next=5,Ea();case 5:return n.t0=t,n.next=8,Ta();case 8:n.t1=n.sent,(0,n.t0)(n.t1),n.next=13;break;case 12:t(r);case 13:case"end":return n.stop()}}),n)}))))}))}function Sa(e,t,n){return Oa.apply(this,arguments)}function Oa(){return Oa=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return i=Aa(t,!0).put((a={},(0,v.default)(a,xa,n),(0,v.default)(a,"value",r),a)),e.abrupt("return",new Ra(i).toPromise());case 2:case"end":return e.stop()}}),e)}))),Oa.apply(this,arguments)}function Pa(e,t){return Ca.apply(this,arguments)}function Ca(){return Ca=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=Aa(t,!1).get(n),e.next=3,new Ra(r).toPromise();case 3:return a=e.sent,e.abrupt("return",void 0===a?null:a.value);case 5:case"end":return e.stop()}}),e)}))),Ca.apply(this,arguments)}function Na(e,t){var n=Aa(e,!0).delete(t);return new Ra(n).toPromise()}var Da=800,Ma=3,La=function(){function e(){(0,h.default)(this,e),this.type="LOCAL",this._shouldAllowMigration=!0,this.listeners={},this.localCache={},this.pollTimer=null,this.pendingWrites=0,this.receiver=null,this.sender=null,this.serviceWorkerReceiverAvailable=!1,this.activeServiceWorker=null,this._workerInitializationPromise=this.initializeServiceWorkerMessaging().then((function(){}),(function(){}))}return(0,p.default)(e,[{key:"_openDb",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(!this.db){e.next=2;break}return e.abrupt("return",this.db);case 2:return e.next=4,Ta();case 4:return this.db=e.sent,e.abrupt("return",this.db);case 6:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"_withRetries",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:n=0;case 1:return e.prev=2,e.next=5,this._openDb();case 5:return r=e.sent,e.next=8,t(r);case 8:return e.abrupt("return",e.sent);case 11:if(e.prev=11,e.t0=e["catch"](2),!(n++>Ma)){e.next=15;break}throw e.t0;case 15:this.db&&(this.db.close(),this.db=void 0);case 16:e.next=1;break;case 18:case"end":return e.stop()}}),e,this,[[2,11]])})));function t(t){return e.apply(this,arguments)}return t}()},{key:"initializeServiceWorkerMessaging",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",va()?this.initializeReceiver():this.initializeSender());case 1:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"initializeReceiver",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t=this;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:this.receiver=da._getInstance(ba()),this.receiver._subscribe("keyChanged",function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(n,r){var a;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,t._poll();case 2:return a=e.sent,e.abrupt("return",{keyProcessed:a.includes(r.key)});case 4:case"end":return e.stop()}}),e)})));return function(t,n){return e.apply(this,arguments)}}()),this.receiver._subscribe("ping",function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",["keyChanged"]);case 1:case"end":return e.stop()}}),e)})));return function(t,n){return e.apply(this,arguments)}}());case 3:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"initializeSender",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t,n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,ga();case 2:if(this.activeServiceWorker=e.sent,this.activeServiceWorker){e.next=5;break}return e.abrupt("return");case 5:return this.sender=new ha(this.activeServiceWorker),e.next=8,this.sender._send("ping",{},800);case 8:if(r=e.sent,r){e.next=11;break}return e.abrupt("return");case 11:(null===(t=r[0])||void 0===t?void 0:t.fulfilled)&&(null===(n=r[0])||void 0===n?void 0:n.value.includes("keyChanged"))&&(this.serviceWorkerReceiverAvailable=!0);case 12:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"notifyServiceWorker",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(this.sender&&this.activeServiceWorker&&ya()===this.activeServiceWorker){e.next=2;break}return e.abrupt("return");case 2:return e.prev=2,e.next=5,this.sender._send("keyChanged",{key:t},this.serviceWorkerReceiverAvailable?800:50);case 5:e.next=9;break;case 7:e.prev=7,e.t0=e["catch"](2);case 9:case"end":return e.stop()}}),e,this,[[2,7]])})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_isAvailable",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(e.prev=0,indexedDB){e.next=3;break}return e.abrupt("return",!1);case 3:return e.next=5,Ta();case 5:return t=e.sent,e.next=8,Sa(t,ta,"1");case 8:return e.next=10,Na(t,ta);case 10:return e.abrupt("return",!0);case 13:e.prev=13,e.t0=e["catch"](0);case 15:return e.abrupt("return",!1);case 16:case"end":return e.stop()}}),e,null,[[0,13]])})));function t(){return e.apply(this,arguments)}return t}()},{key:"_withPendingWrite",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return this.pendingWrites++,e.prev=1,e.next=4,t();case 4:return e.prev=4,this.pendingWrites--,e.finish(4);case 7:case"end":return e.stop()}}),e,this,[[1,,4,7]])})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_set",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r=this;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",this._withPendingWrite((0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,r._withRetries((function(e){return Sa(e,t,n)}));case 2:return r.localCache[t]=n,e.abrupt("return",r.notifyServiceWorker(t));case 4:case"end":return e.stop()}}),e)})))));case 1:case"end":return e.stop()}}),e,this)})));function t(t,n){return e.apply(this,arguments)}return t}()},{key:"_get",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this._withRetries((function(e){return Pa(e,t)}));case 2:return n=e.sent,this.localCache[t]=n,e.abrupt("return",n);case 5:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_remove",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n=this;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",this._withPendingWrite((0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,n._withRetries((function(e){return Na(e,t)}));case 2:return delete n.localCache[t],e.abrupt("return",n.notifyServiceWorker(t));case 4:case"end":return e.stop()}}),e)})))));case 1:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_poll",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t,n,r,a,i,o,u,s,l,d,f;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this._withRetries((function(e){var t=Aa(e,!1).getAll();return new Ra(t).toPromise()}));case 2:if(t=e.sent,t){e.next=5;break}return e.abrupt("return",[]);case 5:if(0===this.pendingWrites){e.next=7;break}return e.abrupt("return",[]);case 7:n=[],r=new Set,a=(0,c.default)(t);try{for(a.s();!(i=a.n()).done;)o=i.value,u=o.fbase_key,s=o.value,r.add(u),JSON.stringify(this.localCache[u])!==JSON.stringify(s)&&(this.notifyListeners(u,s),n.push(u))}catch(h){a.e(h)}finally{a.f()}for(l=0,d=Object.keys(this.localCache);l<d.length;l++)f=d[l],this.localCache[f]&&!r.has(f)&&(this.notifyListeners(f,null),n.push(f));return e.abrupt("return",n);case 13:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"notifyListeners",value:function(e,t){this.localCache[e]=t;var n=this.listeners[e];if(n)for(var r=0,a=Array.from(n);r<a.length;r++){var i=a[r];i(t)}}},{key:"startPolling",value:function(){var e=this;this.stopPolling(),this.pollTimer=setInterval((0,f.default)(regeneratorRuntime.mark((function t(){return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:return t.abrupt("return",e._poll());case 1:case"end":return t.stop()}}),t)}))),Da)}},{key:"stopPolling",value:function(){this.pollTimer&&(clearInterval(this.pollTimer),this.pollTimer=null)}},{key:"_addListener",value:function(e,t){0===Object.keys(this.listeners).length&&this.startPolling(),this.listeners[e]||(this.listeners[e]=new Set,this._get(e)),this.listeners[e].add(t)}},{key:"_removeListener",value:function(e,t){this.listeners[e]&&(this.listeners[e].delete(t),0===this.listeners[e].size&&delete this.listeners[e]),0===Object.keys(this.listeners).length&&this.stopPolling()}}]),e}();La.type="LOCAL";var Ua=La;
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function ja(e,t){return ae(e,"POST","/v2/accounts/mfaSignIn:start",re(e,t))}function Fa(e,t){return ae(e,"POST","/v2/accounts/mfaSignIn:finalize",re(e,t))}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Ba(e){return Va.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Va(){return Va=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,ae(t,"GET","/v1/recaptchaParams");case 2:if(e.t0=e.sent.recaptchaSiteKey,e.t0){e.next=5;break}e.t0="";case 5:return e.abrupt("return",e.t0);case 6:case"end":return e.stop()}}),e)}))),Va.apply(this,arguments)}function za(){var e,t;return null!==(t=null===(e=document.getElementsByTagName("head"))||void 0===e?void 0:e[0])&&void 0!==t?t:document}function $a(e){return new Promise((function(t,n){var r=document.createElement("script");r.setAttribute("src",e),r.onload=t,r.onerror=function(e){var t=L("internal-error");t.customData=e,n(t)},r.type="text/javascript",r.charset="UTF-8",za().appendChild(r)}))}function Wa(e){return"__".concat(e).concat(Math.floor(1e6*Math.random()))}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.i=Ua;var Ha=500,Ga=6e4,qa=1e12,Ka=function(){function e(t){(0,h.default)(this,e),this.auth=t,this.counter=qa,this._widgets=new Map}return(0,p.default)(e,[{key:"render",value:function(e,t){var n=this.counter;return this._widgets.set(n,new Ja(e,this.auth.name,t||{})),this.counter++,n}},{key:"reset",value:function(e){var t,n=e||qa;null===(t=this._widgets.get(n))||void 0===t||t.delete(),this._widgets.delete(n)}},{key:"getResponse",value:function(e){var t,n=e||qa;return(null===(t=this._widgets.get(n))||void 0===t?void 0:t.getResponse())||""}},{key:"execute",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=t||qa,null===(n=this._widgets.get(r))||void 0===n||n.execute(),e.abrupt("return","");case 3:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()}]),e}(),Ja=function(){function e(t,n,r){var a=this;(0,h.default)(this,e),this.params=r,this.timerId=null,this.deleted=!1,this.responseToken=null,this.clickHandler=function(){a.execute()};var i="string"===typeof t?document.getElementById(t):t;B(i,"argument-error",{appName:n}),this.container=i,this.isVisible="invisible"!==this.params.size,this.isVisible?this.execute():this.container.addEventListener("click",this.clickHandler)}return(0,p.default)(e,[{key:"getResponse",value:function(){return this.checkIfDeleted(),this.responseToken}},{key:"delete",value:function(){this.checkIfDeleted(),this.deleted=!0,this.timerId&&(clearTimeout(this.timerId),this.timerId=null),this.container.removeEventListener("click",this.clickHandler)}},{key:"execute",value:function(){var e=this;this.checkIfDeleted(),this.timerId||(this.timerId=window.setTimeout((function(){e.responseToken=Ya(50);var t=e.params,n=t.callback,r=t["expired-callback"];if(n)try{n(e.responseToken)}catch(a){}e.timerId=window.setTimeout((function(){if(e.timerId=null,e.responseToken=null,r)try{r()}catch(a){}e.isVisible&&e.execute()}),Ga)}),Ha))}},{key:"checkIfDeleted",value:function(){if(this.deleted)throw new Error("reCAPTCHA mock was already deleted!")}}]),e}();function Ya(e){for(var t=[],n="1234567890abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ",r=0;r<e;r++)t.push(n.charAt(Math.floor(Math.random()*n.length)));return t.join("")}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var Xa=Wa("rcb"),Za=new Z(3e4,6e4),Qa="https://www.google.com/recaptcha/api.js?",ei=function(){function e(){var t;(0,h.default)(this,e),this.hostLanguage="",this.counter=0,this.librarySeparatelyLoaded=!!(null===(t=pa().grecaptcha)||void 0===t?void 0:t.render)}return(0,p.default)(e,[{key:"load",value:function(e){var t=this,n=arguments.length>1&&void 0!==arguments[1]?arguments[1]:"";return B(ti(n),e,"argument-error"),this.shouldResolveImmediately(n)?Promise.resolve(pa().grecaptcha):new Promise((function(r,a){var i=pa().setTimeout((function(){a(L(e,"network-request-failed"))}),Za.get());pa()[Xa]=function(){pa().clearTimeout(i),delete pa()[Xa];var o=pa().grecaptcha;if(o){var u=o.render;o.render=function(e,n){var r=u(e,n);return t.counter++,r},t.hostLanguage=n,r(o)}else a(L(e,"internal-error"))};var o="".concat(Qa,"?").concat((0,g.querystring)({onload:Xa,render:"explicit",hl:n}));$a(o).catch((function(){clearTimeout(i),a(L(e,"internal-error"))}))}))}},{key:"clearedOneInstance",value:function(){this.counter--}},{key:"shouldResolveImmediately",value:function(e){var t;return!!(null===(t=pa().grecaptcha)||void 0===t?void 0:t.render)&&(e===this.hostLanguage||this.counter>0||this.librarySeparatelyLoaded)}}]),e}();function ti(e){return e.length<=6&&/^\s*[a-zA-Z0-9\-]*\s*$/.test(e)}var ni=function(){function e(){(0,h.default)(this,e)}return(0,p.default)(e,[{key:"load",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",new Ka(t));case 1:case"end":return e.stop()}}),e)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"clearedOneInstance",value:function(){}}]),e}(),ri="recaptcha",ai={theme:"light",type:"image"},ii=function(){function e(t){var n=arguments.length>1&&void 0!==arguments[1]?arguments[1]:Object.assign({},ai),r=arguments.length>2?arguments[2]:void 0;(0,h.default)(this,e),this.parameters=n,this.type=ri,this.destroyed=!1,this.widgetId=null,this.tokenChangeListeners=new Set,this.renderPromise=null,this.recaptcha=null,this.auth=ct(r),this.isInvisible="invisible"===this.parameters.size,B("undefined"!==typeof document,this.auth,"operation-not-supported-in-this-environment");var a="string"===typeof t?document.getElementById(t):t;B(a,this.auth,"argument-error"),this.container=a,this.parameters.callback=this.makeTokenCallback(this.parameters.callback),this._recaptchaLoader=this.auth.settings.appVerificationDisabledForTesting?new ni:new ei,this.validateStartingState()}return(0,p.default)(e,[{key:"verify",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t,n,r,a=this;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return this.assertNotDestroyed(),e.next=3,this.render();case 3:if(t=e.sent,n=this.getAssertedRecaptcha(),r=n.getResponse(t),!r){e.next=8;break}return e.abrupt("return",r);case 8:return e.abrupt("return",new Promise((function(e){var r=function t(n){n&&(a.tokenChangeListeners.delete(t),e(n))};a.tokenChangeListeners.add(r),a.isInvisible&&n.execute(t)})));case 9:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"render",value:function(){var e=this;try{this.assertNotDestroyed()}catch(t){return Promise.reject(t)}return this.renderPromise||(this.renderPromise=this.makeRenderPromise().catch((function(t){throw e.renderPromise=null,t}))),this.renderPromise}},{key:"_reset",value:function(){this.assertNotDestroyed(),null!==this.widgetId&&this.getAssertedRecaptcha().reset(this.widgetId)}},{key:"clear",value:function(){var e=this;this.assertNotDestroyed(),this.destroyed=!0,this._recaptchaLoader.clearedOneInstance(),this.isInvisible||this.container.childNodes.forEach((function(t){e.container.removeChild(t)}))}},{key:"validateStartingState",value:function(){B(!this.parameters.sitekey,this.auth,"argument-error"),B(this.isInvisible||!this.container.hasChildNodes(),this.auth,"argument-error"),B("undefined"!==typeof document,this.auth,"operation-not-supported-in-this-environment")}},{key:"makeTokenCallback",value:function(e){var t=this;return function(n){if(t.tokenChangeListeners.forEach((function(e){return e(n)})),"function"===typeof e)e(n);else if("string"===typeof e){var r=pa()[e];"function"===typeof r&&r(n)}}}},{key:"assertNotDestroyed",value:function(){B(!this.destroyed,this.auth,"internal-error")}},{key:"makeRenderPromise",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t,n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.init();case 2:return this.widgetId||(t=this.container,this.isInvisible||(n=document.createElement("div"),t.appendChild(n),t=n),this.widgetId=this.getAssertedRecaptcha().render(t,this.parameters)),e.abrupt("return",this.widgetId);case 4:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"init",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return B(K()&&!va(),this.auth,"internal-error"),e.next=3,oi();case 3:return e.next=5,this._recaptchaLoader.load(this.auth,this.auth.languageCode||void 0);case 5:return this.recaptcha=e.sent,e.next=8,Ba(this.auth);case 8:t=e.sent,B(t,this.auth,"internal-error"),this.parameters.sitekey=t;case 11:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"getAssertedRecaptcha",value:function(){return B(this.recaptcha,this.auth,"internal-error"),this.recaptcha}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function oi(){var e=null;return new Promise((function(t){"complete"!==document.readyState?(e=function(){return t()},window.addEventListener("load",e)):t()})).catch((function(t){throw e&&window.removeEventListener("load",e),t}))}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.R=ii;var ui=function(){function e(t,n){(0,h.default)(this,e),this.verificationId=t,this.onConfirmation=n}return(0,p.default)(e,[{key:"confirm",value:function(e){var t=Qt._fromVerification(this.verificationId,e);return this.onConfirmation(t)}}]),e}();function si(e,t,n){return ci.apply(this,arguments)}function ci(){return ci=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=ct(t),e.next=3,pi(a,n,(0,g.getModularInstance)(r));case 3:return i=e.sent,e.abrupt("return",new ui(i,(function(e){return Ln(a,e)})));case 5:case"end":return e.stop()}}),e)}))),ci.apply(this,arguments)}function li(e,t,n){return di.apply(this,arguments)}function di(){return di=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=(0,g.getModularInstance)(t),e.next=3,On(!1,a,"phone");case 3:return e.next=5,pi(a.auth,n,(0,g.getModularInstance)(r));case 5:return i=e.sent,e.abrupt("return",new ui(i,(function(e){return jn(a,e)})));case 7:case"end":return e.stop()}}),e)}))),di.apply(this,arguments)}function fi(e,t,n){return hi.apply(this,arguments)}function hi(){return hi=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=(0,g.getModularInstance)(t),e.next=3,pi(a.auth,n,(0,g.getModularInstance)(r));case 3:return i=e.sent,e.abrupt("return",new ui(i,(function(e){return Bn(a,e)})));case 5:case"end":return e.stop()}}),e)}))),hi.apply(this,arguments)}function pi(e,t,n){return mi.apply(this,arguments)}function mi(){return mi=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o,u,s,c,l,d,f;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,r.verify();case 2:if(i=e.sent,e.prev=3,B("string"===typeof i,t,"argument-error"),B(r.type===ri,t,"argument-error"),o="string"===typeof n?{phoneNumber:n}:n,!("session"in o)){e.next=26;break}if(u=o.session,!("phoneNumber"in o)){e.next=17;break}return B("enroll"===u.type,t,"internal-error"),e.next=13,Jr(t,{idToken:u.credential,phoneEnrollmentInfo:{phoneNumber:o.phoneNumber,recaptchaToken:i}});case 13:return s=e.sent,e.abrupt("return",s.phoneSessionInfo.sessionInfo);case 17:return B("signin"===u.type,t,"internal-error"),c=(null===(a=o.multiFactorHint)||void 0===a?void 0:a.uid)||o.multiFactorUid,B(c,t,"missing-multi-factor-info"),e.next=22,ja(t,{mfaPendingCredential:u.credential,mfaEnrollmentId:c,phoneSignInInfo:{recaptchaToken:i}});case 22:return l=e.sent,e.abrupt("return",l.phoneResponseInfo.sessionInfo);case 24:e.next=31;break;case 26:return e.next=28,Wt(t,{phoneNumber:o.phoneNumber,recaptchaToken:i});case 28:return d=e.sent,f=d.sessionInfo,e.abrupt("return",f);case 31:return e.prev=31,r._reset(),e.finish(31);case 34:case"end":return e.stop()}}),e,null,[[3,,31,34]])}))),mi.apply(this,arguments)}function vi(e,t){return gi.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function gi(){return gi=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,Tn((0,g.getModularInstance)(t),n);case 2:case"end":return e.stop()}}),e)}))),gi.apply(this,arguments)}var _i=function(){function e(t){(0,h.default)(this,e),this.providerId=e.PROVIDER_ID,this.auth=ct(t)}return(0,p.default)(e,[{key:"verifyPhoneNumber",value:function(e,t){return pi(this.auth,e,(0,g.getModularInstance)(t))}}],[{key:"credential",value:function(e,t){return Qt._fromVerification(e,t)}},{key:"credentialFromResult",value:function(t){var n=t;return e.credentialFromTaggedObject(n)}},{key:"credentialFromError",value:function(t){return e.credentialFromTaggedObject(t.customData||{})}},{key:"credentialFromTaggedObject",value:function(e){var t=e._tokenResponse;if(!t)return null;var n=t.phoneNumber,r=t.temporaryProof;return n&&r?Qt._fromTokenResponse(n,r):null}}]),e}();
/**
 * @license
 * Copyright 2021 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function yi(e,t){return t?W(t):(B(e._popupRedirectResolver,e,"argument-error"),e._popupRedirectResolver)}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.P=_i,_i.PROVIDER_ID="phone",_i.PHONE_SIGN_IN_METHOD="phone";var bi=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e){var r;return(0,h.default)(this,n),r=t.call(this,"custom","custom"),r.params=e,r}return(0,p.default)(n,[{key:"_getIdTokenResponse",value:function(e){return Bt(e,this._buildIdpRequest())}},{key:"_linkToIdToken",value:function(e,t){return Bt(e,this._buildIdpRequest(t))}},{key:"_getReauthenticationResolver",value:function(e){return Bt(e,this._buildIdpRequest())}},{key:"_buildIdpRequest",value:function(e){var t={requestUri:this.params.requestUri,sessionId:this.params.sessionId,postBody:this.params.postBody,tenantId:this.params.tenantId,pendingToken:this.params.pendingToken,returnSecureToken:!0,returnIdpCredential:!0};return e&&(t.idToken=e),t}}]),n}(vt);function wi(e){return Dn(e.auth,new bi(e),e.bypassAuthState)}function ki(e){var t=e.auth,n=e.user;return B(n,t,"internal-error"),Cn(n,new bi(e),e.bypassAuthState)}function Ii(e){return xi.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function xi(){return xi=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=t.auth,r=t.user,B(r,n,"internal-error"),e.abrupt("return",Tn(r,new bi(t),t.bypassAuthState));case 3:case"end":return e.stop()}}),e)}))),xi.apply(this,arguments)}var Ri=function(){function e(t,n,r,a){var i=arguments.length>4&&void 0!==arguments[4]&&arguments[4];(0,h.default)(this,e),this.auth=t,this.resolver=r,this.user=a,this.bypassAuthState=i,this.pendingPromise=null,this.eventManager=null,this.filter=Array.isArray(n)?n:[n]}return(0,p.default)(e,[{key:"execute",value:function(){var e=this;return new Promise(function(){var t=(0,f.default)(regeneratorRuntime.mark((function t(n,r){return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:return e.pendingPromise={resolve:n,reject:r},t.prev=1,t.next=4,e.resolver._initialize(e.auth);case 4:return e.eventManager=t.sent,t.next=7,e.onExecution();case 7:e.eventManager.registerConsumer(e),t.next=13;break;case 10:t.prev=10,t.t0=t["catch"](1),e.reject(t.t0);case 13:case"end":return t.stop()}}),t,null,[[1,10]])})));return function(e,n){return t.apply(this,arguments)}}())}},{key:"onAuthEvent",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r,a,i,o,u,s;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(n=t.urlResponse,r=t.sessionId,a=t.postBody,i=t.tenantId,o=t.error,u=t.type,!o){e.next=4;break}return this.reject(o),e.abrupt("return");case 4:return s={auth:this.auth,requestUri:n,sessionId:r,tenantId:i||void 0,postBody:a||void 0,user:this.user,bypassAuthState:this.bypassAuthState},e.prev=5,e.t0=this,e.next=9,this.getIdpTask(u)(s);case 9:e.t1=e.sent,e.t0.resolve.call(e.t0,e.t1),e.next=16;break;case 13:e.prev=13,e.t2=e["catch"](5),this.reject(e.t2);case 16:case"end":return e.stop()}}),e,this,[[5,13]])})));function t(t){return e.apply(this,arguments)}return t}()},{key:"onError",value:function(e){this.reject(e)}},{key:"getIdpTask",value:function(e){switch(e){case"signInViaPopup":case"signInViaRedirect":return wi;case"linkViaPopup":case"linkViaRedirect":return Ii;case"reauthViaPopup":case"reauthViaRedirect":return ki;default:M(this.auth,"internal-error")}}},{key:"resolve",value:function(e){z(this.pendingPromise,"Pending promise was never set"),this.pendingPromise.resolve(e),this.unregisterAndCleanUp()}},{key:"reject",value:function(e){z(this.pendingPromise,"Pending promise was never set"),this.pendingPromise.reject(e),this.unregisterAndCleanUp()}},{key:"unregisterAndCleanUp",value:function(){this.eventManager&&this.eventManager.unregisterConsumer(this),this.pendingPromise=null,this.cleanUp()}}]),e}(),Ai=new Z(2e3,1e4);
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Ei(e,t,n){return Ti.apply(this,arguments)}function Ti(){return Ti=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=ct(t),j(t,n,on),i=yi(a,r),o=new Ni(a,"signInViaPopup",n,i),e.abrupt("return",o.executeNotNull());case 5:case"end":return e.stop()}}),e)}))),Ti.apply(this,arguments)}function Si(e,t,n){return Oi.apply(this,arguments)}function Oi(){return Oi=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=(0,g.getModularInstance)(t),j(a.auth,n,on),i=yi(a.auth,r),o=new Ni(a.auth,"reauthViaPopup",n,i,a),e.abrupt("return",o.executeNotNull());case 5:case"end":return e.stop()}}),e)}))),Oi.apply(this,arguments)}function Pi(e,t,n){return Ci.apply(this,arguments)}function Ci(){return Ci=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=(0,g.getModularInstance)(t),j(a.auth,n,on),i=yi(a.auth,r),o=new Ni(a.auth,"linkViaPopup",n,i,a),e.abrupt("return",o.executeNotNull());case 5:case"end":return e.stop()}}),e)}))),Ci.apply(this,arguments)}var Ni=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e,r,a,i,u){var s;return(0,h.default)(this,n),s=t.call(this,e,r,i,u),s.provider=a,s.authWindow=null,s.pollId=null,n.currentPopupAction&&n.currentPopupAction.cancel(),n.currentPopupAction=(0,o.default)(s),s}return(0,p.default)(n,[{key:"executeNotNull",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.execute();case 2:return t=e.sent,B(t,this.auth,"internal-error"),e.abrupt("return",t);case 5:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"onExecution",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t,n=this;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return z(1===this.filter.length,"Popup operations only handle one event"),t=fa(),e.next=4,this.resolver._openPopup(this.auth,this.provider,this.filter[0],t);case 4:this.authWindow=e.sent,this.authWindow.associatedEvent=t,this.resolver._originValidation(this.auth).catch((function(e){n.reject(e)})),this.resolver._isIframeWebStorageSupported(this.auth,(function(e){e||n.reject(L(n.auth,"web-storage-unsupported"))})),this.pollUserCancellation();case 9:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"cancel",value:function(){this.reject(L(this.auth,"cancelled-popup-request"))}},{key:"cleanUp",value:function(){this.authWindow&&this.authWindow.close(),this.pollId&&window.clearTimeout(this.pollId),this.authWindow=null,this.pollId=null,n.currentPopupAction=null}},{key:"pollUserCancellation",value:function(){var e=this,t=function t(){var n,r;(null===(r=null===(n=e.authWindow)||void 0===n?void 0:n.window)||void 0===r?void 0:r.closed)?e.pollId=window.setTimeout((function(){e.pollId=null,e.reject(L(e.auth,"popup-closed-by-user"))}),2e3):e.pollId=window.setTimeout(t,Ai.get())};t()}},{key:"eventId",get:function(){var e;return(null===(e=this.authWindow)||void 0===e?void 0:e.associatedEvent)||null}}]),n}(Ri);Ni.currentPopupAction=null;
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
var Di="pendingRedirect",Mi=new Map,Li=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e,r){var a,i=arguments.length>2&&void 0!==arguments[2]&&arguments[2];return(0,h.default)(this,n),a=t.call(this,e,["signInViaRedirect","linkViaRedirect","reauthViaRedirect","unknown"],r,void 0,i),a.eventId=null,a}return(0,p.default)(n,[{key:"execute",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){var t,r,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(t=Mi.get(this.auth._key()),t){e.next=21;break}return e.prev=2,e.next=5,Ui(this.resolver,this.auth);case 5:if(r=e.sent,!r){e.next=12;break}return e.next=9,(0,a.default)((0,i.default)(n.prototype),"execute",this).call(this);case 9:e.t0=e.sent,e.next=13;break;case 12:e.t0=null;case 13:o=e.t0,t=function(){return Promise.resolve(o)},e.next=20;break;case 17:e.prev=17,e.t1=e["catch"](2),t=function(){return Promise.reject(e.t1)};case 20:Mi.set(this.auth._key(),t);case 21:return this.bypassAuthState||Mi.set(this.auth._key(),(function(){return Promise.resolve(null)})),e.abrupt("return",t());case 23:case"end":return e.stop()}}),e,this,[[2,17]])})));function t(){return e.apply(this,arguments)}return t}()},{key:"onAuthEvent",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if("signInViaRedirect"!==t.type){e.next=4;break}return e.abrupt("return",(0,a.default)((0,i.default)(n.prototype),"onAuthEvent",this).call(this,t));case 4:if("unknown"!==t.type){e.next=7;break}return this.resolve(null),e.abrupt("return");case 7:if(!t.eventId){e.next=17;break}return e.next=10,this.auth._redirectUserForId(t.eventId);case 10:if(r=e.sent,!r){e.next=16;break}return this.user=r,e.abrupt("return",(0,a.default)((0,i.default)(n.prototype),"onAuthEvent",this).call(this,t));case 16:this.resolve(null);case 17:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"onExecution",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:case"end":return e.stop()}}),e)})));function t(){return e.apply(this,arguments)}return t}()},{key:"cleanUp",value:function(){}}]),n}(Ri);function Ui(e,t){return ji.apply(this,arguments)}function ji(){return ji=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=Wi(n),a=$i(t),e.next=4,a._isAvailable();case 4:if(e.sent){e.next=6;break}return e.abrupt("return",!1);case 6:return e.next=8,a._get(r);case 8:return e.t0=e.sent,i="true"===e.t0,e.next=12,a._remove(r);case 12:return e.abrupt("return",i);case 13:case"end":return e.stop()}}),e)}))),ji.apply(this,arguments)}function Fi(e,t){return Bi.apply(this,arguments)}function Bi(){return Bi=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",$i(t)._set(Wi(n),"true"));case 1:case"end":return e.stop()}}),e)}))),Bi.apply(this,arguments)}function Vi(){Mi.clear()}function zi(e,t){Mi.set(e._key(),t)}function $i(e){return W(e._redirectPersistence)}function Wi(e){return We(Di,e.config.apiKey,e.name)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Hi(e,t,n){return Gi(e,t,n)}function Gi(e,t,n){return qi.apply(this,arguments)}function qi(){return qi=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=ct(t),j(t,n,on),i=yi(a,r),e.next=5,Fi(i,a);case 5:return e.abrupt("return",i._openRedirect(a,n,"signInViaRedirect"));case 6:case"end":return e.stop()}}),e)}))),qi.apply(this,arguments)}function Ki(e,t,n){return Ji(e,t,n)}function Ji(e,t,n){return Yi.apply(this,arguments)}function Yi(){return Yi=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=(0,g.getModularInstance)(t),j(a.auth,n,on),i=yi(a.auth,r),e.next=5,Fi(i,a.auth);case 5:return e.next=7,ao(a);case 7:return o=e.sent,e.abrupt("return",i._openRedirect(a.auth,n,"reauthViaRedirect",o));case 9:case"end":return e.stop()}}),e)}))),Yi.apply(this,arguments)}function Xi(e,t,n){return Zi(e,t,n)}function Zi(e,t,n){return Qi.apply(this,arguments)}function Qi(){return Qi=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=(0,g.getModularInstance)(t),j(a.auth,n,on),i=yi(a.auth,r),e.next=5,On(!1,a,n.providerId);case 5:return e.next=7,Fi(i,a.auth);case 7:return e.next=9,ao(a);case 9:return o=e.sent,e.abrupt("return",i._openRedirect(a.auth,n,"linkViaRedirect",o));case 11:case"end":return e.stop()}}),e)}))),Qi.apply(this,arguments)}function eo(e,t){return to.apply(this,arguments)}function to(){return to=(0,f.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,ct(t)._initializationPromise;case 2:return e.abrupt("return",no(t,n,!1));case 3:case"end":return e.stop()}}),e)}))),to.apply(this,arguments)}function no(e,t){return ro.apply(this,arguments)}function ro(){return ro=(0,f.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o,u,s=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return r=s.length>2&&void 0!==s[2]&&s[2],a=ct(t),i=yi(a,n),o=new Li(a,i,r),e.next=6,o.execute();case 6:if(u=e.sent,!u||r){e.next=13;break}return delete u.user._redirectEventId,e.next=11,a._persistUserIfCurrent(u.user);case 11:return e.next=13,a._setRedirectUser(null,n);case 13:return e.abrupt("return",u);case 14:case"end":return e.stop()}}),e)}))),ro.apply(this,arguments)}function ao(e){return io.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function io(){return io=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=fa("".concat(t.uid,":::")),t._redirectEventId=n,e.next=4,t.auth._setRedirectUser(t);case 4:return e.next=6,t.auth._persistUserIfCurrent(t);case 6:return e.abrupt("return",n);case 7:case"end":return e.stop()}}),e)}))),io.apply(this,arguments)}var oo=6e5,uo=function(){function e(t){(0,h.default)(this,e),this.auth=t,this.cachedEventUids=new Set,this.consumers=new Set,this.queuedRedirectEvent=null,this.hasHandledPotentialRedirect=!1,this.lastProcessedEventTime=Date.now()}return(0,p.default)(e,[{key:"registerConsumer",value:function(e){this.consumers.add(e),this.queuedRedirectEvent&&this.isEventForConsumer(this.queuedRedirectEvent,e)&&(this.sendToConsumer(this.queuedRedirectEvent,e),this.saveEventToCache(this.queuedRedirectEvent),this.queuedRedirectEvent=null)}},{key:"unregisterConsumer",value:function(e){this.consumers.delete(e)}},{key:"onEvent",value:function(e){var t=this;if(this.hasEventBeenHandled(e))return!1;var n=!1;return this.consumers.forEach((function(r){t.isEventForConsumer(e,r)&&(n=!0,t.sendToConsumer(e,r),t.saveEventToCache(e))})),this.hasHandledPotentialRedirect||!lo(e)||(this.hasHandledPotentialRedirect=!0,n||(this.queuedRedirectEvent=e,n=!0)),n}},{key:"sendToConsumer",value:function(e,t){var n;if(e.error&&!co(e)){var r=(null===(n=e.error.code)||void 0===n?void 0:n.split("auth/")[1])||"internal-error";t.onError(L(this.auth,r))}else t.onAuthEvent(e)}},{key:"isEventForConsumer",value:function(e,t){var n=null===t.eventId||!!e.eventId&&e.eventId===t.eventId;return t.filter.includes(e.type)&&n}},{key:"hasEventBeenHandled",value:function(e){return Date.now()-this.lastProcessedEventTime>=oo&&this.cachedEventUids.clear(),this.cachedEventUids.has(so(e))}},{key:"saveEventToCache",value:function(e){this.cachedEventUids.add(so(e)),this.lastProcessedEventTime=Date.now()}}]),e}();function so(e){return[e.type,e.eventId,e.sessionId,e.tenantId].filter((function(e){return e})).join("-")}function co(e){var t=e.type,n=e.error;return"unknown"===t&&(null===n||void 0===n?void 0:n.code)==="auth/".concat("no-auth-event")}function lo(e){switch(e.type){case"signInViaRedirect":case"linkViaRedirect":case"reauthViaRedirect":return!0;case"unknown":return co(e);default:return!1}}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function fo(e){return ho.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function ho(){return ho=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=r.length>1&&void 0!==r[1]?r[1]:{},e.abrupt("return",ae(t,"GET","/v1/projects",n));case 2:case"end":return e.stop()}}),e)}))),ho.apply(this,arguments)}t.aA=uo;var po=/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}$/,mo=/^https?/;function vo(e){return go.apply(this,arguments)}function go(){return go=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r,a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(!t.config.emulator){e.next=2;break}return e.abrupt("return");case 2:return e.next=4,fo(t);case 4:n=e.sent,r=n.authorizedDomains,a=(0,c.default)(r),e.prev=7,a.s();case 9:if((i=a.n()).done){e.next=20;break}if(o=i.value,e.prev=11,!_o(o)){e.next=14;break}return e.abrupt("return");case 14:e.next=18;break;case 16:e.prev=16,e.t0=e["catch"](11);case 18:e.next=9;break;case 20:e.next=25;break;case 22:e.prev=22,e.t1=e["catch"](7),a.e(e.t1);case 25:return e.prev=25,a.f(),e.finish(25);case 28:M(t,"unauthorized-domain");case 29:case"end":return e.stop()}}),e,null,[[7,22,25,28],[11,16]])}))),go.apply(this,arguments)}function _o(e){var t=q(),n=new URL(t),r=n.protocol,a=n.hostname;if(e.startsWith("chrome-extension://")){var i=new URL(e);return""===i.hostname&&""===a?"chrome-extension:"===r&&e.replace("chrome-extension://","")===t.replace("chrome-extension://",""):"chrome-extension:"===r&&i.hostname===a}if(!mo.test(r))return!1;if(po.test(e))return a===e;var o=e.replace(/\./g,"\\."),u=new RegExp("^(.+\\."+o+"|"+o+")$","i");return u.test(a)}
/**
 * @license
 * Copyright 2020 Google LLC.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var yo=new Z(3e4,6e4);function bo(){var e=pa().___jsl;if(null===e||void 0===e?void 0:e.H)for(var t=0,n=Object.keys(e.H);t<n.length;t++){var r=n[t];if(e.H[r].r=e.H[r].r||[],e.H[r].L=e.H[r].L||[],e.H[r].r=(0,m.default)(e.H[r].L),e.CP)for(var a=0;a<e.CP.length;a++)e.CP[a]=null}}function wo(e){return new Promise((function(t,n){var r,a,i;function o(){bo(),gapi.load("gapi.iframes",{callback:function(){t(gapi.iframes.getContext())},ontimeout:function(){bo(),n(L(e,"network-request-failed"))},timeout:yo.get()})}if(null===(a=null===(r=pa().gapi)||void 0===r?void 0:r.iframes)||void 0===a?void 0:a.Iframe)t(gapi.iframes.getContext());else{if(!(null===(i=pa().gapi)||void 0===i?void 0:i.load)){var u=Wa("iframefcb");return pa()[u]=function(){gapi.load?o():n(L(e,"network-request-failed"))},$a("https://apis.google.com/js/api.js?onload=".concat(u)).catch((function(e){return n(e)}))}o()}})).catch((function(e){throw ko=null,e}))}var ko=null;function Io(e){return ko=ko||wo(e),ko}
/**
 * @license
 * Copyright 2020 Google LLC.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var xo=new Z(5e3,15e3),Ro="__/auth/iframe",Ao="emulator/auth/iframe",Eo={style:{position:"absolute",top:"-100px",width:"1px",height:"1px"},"aria-hidden":"true",tabindex:"-1"},To=new Map([["identitytoolkit.googleapis.com","p"],["staging-identitytoolkit.sandbox.googleapis.com","s"],["test-identitytoolkit.sandbox.googleapis.com","t"]]);function So(e){var t=e.config;B(t.authDomain,e,"auth-domain-config-required");var n=t.emulator?Q(t,Ao):"https://".concat(e.config.authDomain,"/").concat(Ro),r={apiKey:t.apiKey,appName:e.name,v:_.SDK_VERSION},a=To.get(e.config.apiHost);a&&(r.eid=a);var i=e._getFrameworks();return i.length&&(r.fw=i.join(",")),"".concat(n,"?").concat((0,g.querystring)(r).slice(1))}function Oo(e){return Po.apply(this,arguments)}
/**
 * @license
 * Copyright 2020 Google LLC.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Po(){return Po=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,Io(t);case 2:return n=e.sent,r=pa().gapi,B(r,t,"internal-error"),e.abrupt("return",n.open({where:document.body,url:So(t),messageHandlersFilter:r.iframes.CROSS_ORIGIN_IFRAMES_FILTER,attributes:Eo,dontclear:!0},(function(e){return new Promise(function(){var n=(0,f.default)(regeneratorRuntime.mark((function n(r,a){var i,o,u;return regeneratorRuntime.wrap((function(n){while(1)switch(n.prev=n.next){case 0:return u=function(){pa().clearTimeout(o),r(e)},n.next=3,e.restyle({setHideOnLeave:!1});case 3:i=L(t,"network-request-failed"),o=pa().setTimeout((function(){a(i)}),xo.get()),e.ping(u).then(u,(function(){a(i)}));case 6:case"end":return n.stop()}}),n)})));return function(e,t){return n.apply(this,arguments)}}())})));case 6:case"end":return e.stop()}}),e)}))),Po.apply(this,arguments)}var Co={location:"yes",resizable:"yes",statusbar:"yes",toolbar:"no"},No=500,Do=600,Mo="_blank",Lo="http://localhost",Uo=function(){function e(t){(0,h.default)(this,e),this.window=t,this.associatedEvent=null}return(0,p.default)(e,[{key:"close",value:function(){if(this.window)try{this.window.close()}catch(e){}}}]),e}();function jo(e,t,n){var r=arguments.length>3&&void 0!==arguments[3]?arguments[3]:No,a=arguments.length>4&&void 0!==arguments[4]?arguments[4]:Do,i=Math.max((window.screen.availHeight-a)/2,0).toString(),o=Math.max((window.screen.availWidth-r)/2,0).toString(),u="",s=Object.assign(Object.assign({},Co),{width:r.toString(),height:a.toString(),top:i,left:o}),c=(0,g.getUA)().toLowerCase();n&&(u=Je(c)?Mo:n),qe(c)&&(t=t||Lo,s.scrollbars="yes");var l=Object.entries(s).reduce((function(e,t){var n=(0,d.default)(t,2),r=n[0],a=n[1];return"".concat(e).concat(r,"=").concat(a,",")}),"");if(nt(c)&&"_self"!==u)return Fo(t||"",u),new Uo(null);var f=window.open(t||"",u,l);B(f,e,"popup-blocked");try{f.focus()}catch(h){}return new Uo(f)}function Fo(e,t){var n=document.createElement("a");n.href=e,n.target=t;var r=document.createEvent("MouseEvent");r.initMouseEvent("click",!0,!0,window,1,0,0,0,0,!1,!1,!1,!1,1,null),n.dispatchEvent(r)}
/**
 * @license
 * Copyright 2021 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.aJ=Uo;var Bo="__/auth/handler",Vo="emulator/auth/handler";function zo(e,t,n,r,a,i){B(e.config.authDomain,e,"auth-domain-config-required"),B(e.config.apiKey,e,"invalid-api-key");var o={apiKey:e.config.apiKey,appName:e.name,authType:n,redirectUrl:r,v:_.SDK_VERSION,eventId:a};if(t instanceof on){t.setDefaultLanguage(e.languageCode),o.providerId=t.providerId||"",(0,g.isEmpty)(t.getCustomParameters())||(o.customParameters=JSON.stringify(t.getCustomParameters()));for(var u=0,s=Object.entries(i||{});u<s.length;u++){var c=(0,d.default)(s[u],2),l=c[0],f=c[1];o[l]=f}}if(t instanceof un){var h=t.getScopes().filter((function(e){return""!==e}));h.length>0&&(o.scopes=h.join(","))}e.tenantId&&(o.tid=e.tenantId);for(var p=o,m=0,v=Object.keys(p);m<v.length;m++){var y=v[m];void 0===p[y]&&delete p[y]}return"".concat($o(e),"?").concat((0,g.querystring)(p).slice(1))}function $o(e){var t=e.config;return t.emulator?Q(t,Vo):"https://".concat(t.authDomain,"/").concat(Bo)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var Wo="webStorageSupport",Ho=function(){function e(){(0,h.default)(this,e),this.eventManagers={},this.iframes={},this.originValidationPromises={},this._redirectPersistence=ca,this._completeRedirectFn=no,this._overrideRedirectResult=zi}return(0,p.default)(e,[{key:"_openPopup",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r,a){var i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return z(null===(i=this.eventManagers[t._key()])||void 0===i?void 0:i.manager,"_initialize() not called before _openPopup()"),o=zo(t,n,r,q(),a),e.abrupt("return",jo(t,o,fa()));case 3:case"end":return e.stop()}}),e,this)})));function t(t,n,r,a){return e.apply(this,arguments)}return t}()},{key:"_openRedirect",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t,n,r,a){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this._originValidation(t);case 2:return ma(zo(t,n,r,q(),a)),e.abrupt("return",new Promise((function(){})));case 4:case"end":return e.stop()}}),e,this)})));function t(t,n,r,a){return e.apply(this,arguments)}return t}()},{key:"_initialize",value:function(e){var t=this,n=e._key();if(this.eventManagers[n]){var r=this.eventManagers[n],a=r.manager,i=r.promise;return a?Promise.resolve(a):(z(i,"If manager is not set, promise should be"),i)}var o=this.initAndGetManager(e);return this.eventManagers[n]={promise:o},o.catch((function(){delete t.eventManagers[n]})),o}},{key:"initAndGetManager",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,Oo(t);case 2:return n=e.sent,r=new uo(t),n.register("authEvent",(function(e){B(null===e||void 0===e?void 0:e.authEvent,t,"invalid-auth-event");var n=r.onEvent(e.authEvent);return{status:n?"ACK":"ERROR"}}),gapi.iframes.CROSS_ORIGIN_IFRAMES_FILTER),this.eventManagers[t._key()]={manager:r},this.iframes[t._key()]=n,e.abrupt("return",r);case 8:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_isIframeWebStorageSupported",value:function(e,t){var n=this.iframes[e._key()];n.send(Wo,{type:Wo},(function(n){var r,a=null===(r=null===n||void 0===n?void 0:n[0])||void 0===r?void 0:r[Wo];void 0!==a&&t(!!a),M(e,"internal-error")}),gapi.iframes.CROSS_ORIGIN_IFRAMES_FILTER)}},{key:"_originValidation",value:function(e){var t=e._key();return this.originValidationPromises[t]||(this.originValidationPromises[t]=vo(e)),this.originValidationPromises[t]}},{key:"_shouldInitProactively",get:function(){return at()||Ke()||et()}}]),e}(),Go=Ho;t.k=Go;var qo=function(){function e(t){(0,h.default)(this,e),this.factorId=t}return(0,p.default)(e,[{key:"_process",value:function(e,t,n){switch(t.type){case"enroll":return this._finalizeEnroll(e,t.credential,n);case"signin":return this._finalizeSignIn(e,t.credential);default:return V("unexpected MultiFactorSessionType")}}}]),e}(),Ko=function(e){(0,u.default)(n,e);var t=(0,s.default)(n);function n(e){var r;return(0,h.default)(this,n),r=t.call(this,"phone"),r.credential=e,r}return(0,p.default)(n,[{key:"_finalizeEnroll",value:function(e,t,n){return Yr(e,{idToken:t,displayName:n,phoneVerificationInfo:this.credential._makeVerificationRequest()})}},{key:"_finalizeSignIn",value:function(e,t){return Fa(e,{mfaPendingCredential:t,phoneVerificationInfo:this.credential._makeVerificationRequest()})}}],[{key:"_fromCredential",value:function(e){return new n(e)}}]),n}(qo),Jo=function(){function e(){(0,h.default)(this,e)}return(0,p.default)(e,null,[{key:"assertion",value:function(e){return Ko._fromCredential(e)}}]),e}();t.m=Jo,Jo.FACTOR_ID="phone";var Yo="@firebase/auth",Xo="0.20.5",Zo=function(){function e(t){(0,h.default)(this,e),this.auth=t,this.internalListeners=new Map}return(0,p.default)(e,[{key:"getUid",value:function(){var e;return this.assertAuthConfigured(),(null===(e=this.auth.currentUser)||void 0===e?void 0:e.uid)||null}},{key:"getToken",value:function(){var e=(0,f.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return this.assertAuthConfigured(),e.next=3,this.auth._initializationPromise;case 3:if(this.auth.currentUser){e.next=5;break}return e.abrupt("return",null);case 5:return e.next=7,this.auth.currentUser.getIdToken(t);case 7:return n=e.sent,e.abrupt("return",{accessToken:n});case 9:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"addAuthTokenListener",value:function(e){if(this.assertAuthConfigured(),!this.internalListeners.has(e)){var t=this.auth.onIdTokenChanged((function(t){var n;e((null===(n=t)||void 0===n?void 0:n.stsTokenManager.accessToken)||null)}));this.internalListeners.set(e,t),this.updateProactiveRefresh()}}},{key:"removeAuthTokenListener",value:function(e){this.assertAuthConfigured();var t=this.internalListeners.get(e);t&&(this.internalListeners.delete(e),t(),this.updateProactiveRefresh())}},{key:"assertAuthConfigured",value:function(){B(this.auth._initializationPromise,"dependent-sdk-initialized-before-auth")}},{key:"updateProactiveRefresh",value:function(){this.internalListeners.size>0?this.auth._startProactiveRefresh():this.auth._stopProactiveRefresh()}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function Qo(e){switch(e){case"Node":return"node";case"ReactNative":return"rn";case"Worker":return"webworker";case"Cordova":return"cordova";default:return}}function eu(e){(0,_._registerComponent)(new w.Component("auth",(function(t,n){var r=n.options,a=t.getProvider("app").getImmediate(),i=t.getProvider("heartbeat"),o=a.options,u=o.apiKey,s=o.authDomain;return function(t,n){B(u&&!u.includes(":"),"invalid-api-key",{appName:t.name}),B(!(null===s||void 0===s?void 0:s.includes(":")),"argument-error",{appName:t.name});var a={apiKey:u,authDomain:s,clientPlatform:e,apiHost:"identitytoolkit.googleapis.com",tokenApiHost:"securetoken.googleapis.com",apiScheme:"https",sdkClientVersion:ot(e)},i=new st(t,n,a);return G(i,r),i}(a,i)}),"PUBLIC").setInstantiationMode("EXPLICIT").setInstanceCreatedCallback((function(e,t,n){var r=e.getProvider("auth-internal");r.initialize()}))),(0,_._registerComponent)(new w.Component("auth-internal",(function(e){var t=ct(e.getProvider("auth").getImmediate());return function(e){return new Zo(e)}(t)}),"PRIVATE").setInstantiationMode("EXPLICIT")),(0,_.registerVersion)(Yo,Xo,Qo(e)),(0,_.registerVersion)(Yo,Xo,"esm2017")}
/**
 * @license
 * Copyright 2021 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function tu(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,_.getApp)(),t=(0,_._getProvider)(e,"auth");return t.isInitialized()?t.getImmediate():H(e,{popupRedirectResolver:Go,persistence:[Ua,ua,ca]})}eu("Browser")}).call(this,n("0de9")["log"])},"257e":function(e,t,n){"use strict";function r(e){if(void 0===e)throw new ReferenceError("this hasn't been initialised - super() hasn't been called");return e}Object.defineProperty(t,"__esModule",{value:!0}),t.default=r},"262e":function(e,t,n){"use strict";Object.defineProperty(t,"__esModule",{value:!0}),t.default=i;var r=a(n("b380"));function a(e){return e&&e.__esModule?e:{default:e}}function i(e,t){if("function"!==typeof t&&null!==t)throw new TypeError("Super expression must either be null or a function");e.prototype=Object.create(t&&t.prototype,{constructor:{value:e,writable:!0,configurable:!0}}),t&&(0,r.default)(e,t)}},2909:function(e,t,n){"use strict";Object.defineProperty(t,"__esModule",{value:!0}),t.default=s;var r=u(n("6005")),a=u(n("db90")),i=u(n("06c5")),o=u(n("3427"));function u(e){return e&&e.__esModule?e:{default:e}}function s(e){return(0,r.default)(e)||(0,a.default)(e)||(0,i.default)(e)||(0,o.default)()}},"2a53":function(e,t,n){"use strict";(function(e){var r=n("4ea4");n("4160"),n("a630"),n("caad"),n("d81d"),n("fb6a"),n("c19f"),n("ace4"),n("4ec9"),n("d3b7"),n("ac1f"),n("25f0"),n("6062"),n("2532"),n("3ca3"),n("4d90"),n("1276"),n("2ca0"),n("5cc6"),n("9a8c"),n("a975"),n("735e"),n("c1ac"),n("d139"),n("3a7b"),n("d5d6"),n("82f8"),n("e91f"),n("60bd"),n("5f96"),n("3280"),n("3fcc"),n("ca91"),n("25a1"),n("cd26"),n("2954"),n("649e"),n("219c"),n("b39a"),n("72f7"),n("159b"),n("ddb0"),Object.defineProperty(t,"__esModule",{value:!0}),t.addFrameworkForLogging=W,Object.defineProperty(t,"ActionCodeOperation",{enumerable:!0,get:function(){return f.A}}),Object.defineProperty(t,"ActionCodeURL",{enumerable:!0,get:function(){return f.ad}}),Object.defineProperty(t,"AuthCredential",{enumerable:!0,get:function(){return f.H}}),Object.defineProperty(t,"AuthErrorCodes",{enumerable:!0,get:function(){return f.D}}),Object.defineProperty(t,"AuthImpl",{enumerable:!0,get:function(){return f.aG}}),Object.defineProperty(t,"AuthPopup",{enumerable:!0,get:function(){return f.aJ}}),Object.defineProperty(t,"EmailAuthCredential",{enumerable:!0,get:function(){return f.I}}),Object.defineProperty(t,"EmailAuthProvider",{enumerable:!0,get:function(){return f.M}}),Object.defineProperty(t,"FacebookAuthProvider",{enumerable:!0,get:function(){return f.N}}),Object.defineProperty(t,"FactorId",{enumerable:!0,get:function(){return f.F}}),Object.defineProperty(t,"FetchProvider",{enumerable:!0,get:function(){return f.aK}}),Object.defineProperty(t,"GithubAuthProvider",{enumerable:!0,get:function(){return f.T}}),Object.defineProperty(t,"GoogleAuthProvider",{enumerable:!0,get:function(){return f.Q}}),Object.defineProperty(t,"OAuthCredential",{enumerable:!0,get:function(){return f.J}}),Object.defineProperty(t,"OAuthProvider",{enumerable:!0,get:function(){return f.U}}),Object.defineProperty(t,"OperationType",{enumerable:!0,get:function(){return f.O}}),Object.defineProperty(t,"PhoneAuthCredential",{enumerable:!0,get:function(){return f.K}}),Object.defineProperty(t,"PhoneAuthProvider",{enumerable:!0,get:function(){return f.P}}),Object.defineProperty(t,"PhoneMultiFactorGenerator",{enumerable:!0,get:function(){return f.m}}),Object.defineProperty(t,"ProviderId",{enumerable:!0,get:function(){return f.o}}),Object.defineProperty(t,"RecaptchaVerifier",{enumerable:!0,get:function(){return f.R}}),Object.defineProperty(t,"SAMLAuthCredential",{enumerable:!0,get:function(){return f.aL}}),Object.defineProperty(t,"SAMLAuthProvider",{enumerable:!0,get:function(){return f.V}}),Object.defineProperty(t,"SignInMethod",{enumerable:!0,get:function(){return f.S}}),Object.defineProperty(t,"TwitterAuthProvider",{enumerable:!0,get:function(){return f.W}}),Object.defineProperty(t,"UserImpl",{enumerable:!0,get:function(){return f.aF}}),Object.defineProperty(t,"_assert",{enumerable:!0,get:function(){return f.ax}}),Object.defineProperty(t,"_castAuth",{enumerable:!0,get:function(){return f.aE}}),Object.defineProperty(t,"_fail",{enumerable:!0,get:function(){return f.at}}),Object.defineProperty(t,"_generateEventId",{enumerable:!0,get:function(){return f.aI}}),Object.defineProperty(t,"_getClientVersion",{enumerable:!0,get:function(){return f.aH}}),Object.defineProperty(t,"_getInstance",{enumerable:!0,get:function(){return f.ay}}),Object.defineProperty(t,"_getRedirectResult",{enumerable:!0,get:function(){return f.aB}}),Object.defineProperty(t,"_overrideRedirectResult",{enumerable:!0,get:function(){return f.aC}}),Object.defineProperty(t,"_persistenceKeyName",{enumerable:!0,get:function(){return f.az}}),Object.defineProperty(t,"applyActionCode",{enumerable:!0,get:function(){return f.a2}}),Object.defineProperty(t,"beforeAuthStateChanged",{enumerable:!0,get:function(){return f.t}}),Object.defineProperty(t,"browserLocalPersistence",{enumerable:!0,get:function(){return f.b}}),Object.defineProperty(t,"browserPopupRedirectResolver",{enumerable:!0,get:function(){return f.k}}),Object.defineProperty(t,"browserSessionPersistence",{enumerable:!0,get:function(){return f.a}}),Object.defineProperty(t,"checkActionCode",{enumerable:!0,get:function(){return f.a3}}),Object.defineProperty(t,"confirmPasswordReset",{enumerable:!0,get:function(){return f.a1}}),Object.defineProperty(t,"connectAuthEmulator",{enumerable:!0,get:function(){return f.G}}),Object.defineProperty(t,"createUserWithEmailAndPassword",{enumerable:!0,get:function(){return f.a5}}),Object.defineProperty(t,"debugErrorMap",{enumerable:!0,get:function(){return f.B}}),Object.defineProperty(t,"deleteUser",{enumerable:!0,get:function(){return f.z}}),Object.defineProperty(t,"fetchSignInMethodsForEmail",{enumerable:!0,get:function(){return f.aa}}),Object.defineProperty(t,"getAdditionalUserInfo",{enumerable:!0,get:function(){return f.al}}),Object.defineProperty(t,"getAuth",{enumerable:!0,get:function(){return f.n}}),Object.defineProperty(t,"getIdToken",{enumerable:!0,get:function(){return f.ai}}),Object.defineProperty(t,"getIdTokenResult",{enumerable:!0,get:function(){return f.aj}}),Object.defineProperty(t,"getMultiFactorResolver",{enumerable:!0,get:function(){return f.an}}),Object.defineProperty(t,"getRedirectResult",{enumerable:!0,get:function(){return f.j}}),Object.defineProperty(t,"inMemoryPersistence",{enumerable:!0,get:function(){return f.L}}),Object.defineProperty(t,"indexedDBLocalPersistence",{enumerable:!0,get:function(){return f.i}}),Object.defineProperty(t,"initializeAuth",{enumerable:!0,get:function(){return f.E}}),Object.defineProperty(t,"isSignInWithEmailLink",{enumerable:!0,get:function(){return f.a8}}),Object.defineProperty(t,"linkWithCredential",{enumerable:!0,get:function(){return f.Z}}),Object.defineProperty(t,"linkWithPhoneNumber",{enumerable:!0,get:function(){return f.l}}),Object.defineProperty(t,"linkWithPopup",{enumerable:!0,get:function(){return f.d}}),Object.defineProperty(t,"linkWithRedirect",{enumerable:!0,get:function(){return f.g}}),Object.defineProperty(t,"multiFactor",{enumerable:!0,get:function(){return f.ao}}),Object.defineProperty(t,"onAuthStateChanged",{enumerable:!0,get:function(){return f.v}}),Object.defineProperty(t,"onIdTokenChanged",{enumerable:!0,get:function(){return f.q}}),Object.defineProperty(t,"parseActionCodeURL",{enumerable:!0,get:function(){return f.ae}}),Object.defineProperty(t,"prodErrorMap",{enumerable:!0,get:function(){return f.C}}),Object.defineProperty(t,"reauthenticateWithCredential",{enumerable:!0,get:function(){return f._}}),Object.defineProperty(t,"reauthenticateWithPhoneNumber",{enumerable:!0,get:function(){return f.r}}),Object.defineProperty(t,"reauthenticateWithPopup",{enumerable:!0,get:function(){return f.e}}),Object.defineProperty(t,"reauthenticateWithRedirect",{enumerable:!0,get:function(){return f.h}}),Object.defineProperty(t,"reload",{enumerable:!0,get:function(){return f.am}}),Object.defineProperty(t,"sendEmailVerification",{enumerable:!0,get:function(){return f.ab}}),Object.defineProperty(t,"sendPasswordResetEmail",{enumerable:!0,get:function(){return f.a0}}),Object.defineProperty(t,"sendSignInLinkToEmail",{enumerable:!0,get:function(){return f.a7}}),Object.defineProperty(t,"setPersistence",{enumerable:!0,get:function(){return f.p}}),Object.defineProperty(t,"signInAnonymously",{enumerable:!0,get:function(){return f.X}}),Object.defineProperty(t,"signInWithCredential",{enumerable:!0,get:function(){return f.Y}}),Object.defineProperty(t,"signInWithCustomToken",{enumerable:!0,get:function(){return f.$}}),Object.defineProperty(t,"signInWithEmailAndPassword",{enumerable:!0,get:function(){return f.a6}}),Object.defineProperty(t,"signInWithEmailLink",{enumerable:!0,get:function(){return f.a9}}),Object.defineProperty(t,"signInWithPhoneNumber",{enumerable:!0,get:function(){return f.s}}),Object.defineProperty(t,"signInWithPopup",{enumerable:!0,get:function(){return f.c}}),Object.defineProperty(t,"signInWithRedirect",{enumerable:!0,get:function(){return f.f}}),Object.defineProperty(t,"signOut",{enumerable:!0,get:function(){return f.y}}),Object.defineProperty(t,"unlink",{enumerable:!0,get:function(){return f.ak}}),Object.defineProperty(t,"updateCurrentUser",{enumerable:!0,get:function(){return f.x}}),Object.defineProperty(t,"updateEmail",{enumerable:!0,get:function(){return f.ag}}),Object.defineProperty(t,"updatePassword",{enumerable:!0,get:function(){return f.ah}}),Object.defineProperty(t,"updatePhoneNumber",{enumerable:!0,get:function(){return f.u}}),Object.defineProperty(t,"updateProfile",{enumerable:!0,get:function(){return f.af}}),Object.defineProperty(t,"useDeviceLanguage",{enumerable:!0,get:function(){return f.w}}),Object.defineProperty(t,"verifyBeforeUpdateEmail",{enumerable:!0,get:function(){return f.ac}}),Object.defineProperty(t,"verifyPasswordResetCode",{enumerable:!0,get:function(){return f.a4}}),t.cordovaPopupRedirectResolver=void 0;var a=r(n("4f96"));n("96cf");var i=r(n("d4ec")),o=r(n("bee2")),u=r(n("45eb")),s=r(n("7e84")),c=r(n("262e")),l=r(n("2caf")),d=r(n("1da1")),f=n("22f6"),h=n("0ab9");
/**
 * @license
 * Copyright 2021 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function p(){return window}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */n("4980"),n("9ab4"),n("7646"),n("ebd1");var m=2e3;function v(e,t,n){return g.apply(this,arguments)}function g(){return g=(0,d.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o,u,s;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return i=p(),o=i.BuildInfo,(0,f.aq)(n.sessionId,"AuthEvent did not contain a session ID"),e.next=4,x(n.sessionId);case 4:return u=e.sent,s={},(0,f.ar)()?s["ibi"]=o.packageName:(0,f.as)()?s["apn"]=o.packageName:(0,f.at)(t,"operation-not-supported-in-this-environment"),o.displayName&&(s["appDisplayName"]=o.displayName),s["sessionId"]=u,e.abrupt("return",(0,f.au)(t,r,n.type,void 0,null!==(a=n.eventId)&&void 0!==a?a:void 0,s));case 10:case"end":return e.stop()}}),e)}))),g.apply(this,arguments)}function _(e){return y.apply(this,arguments)}function y(){return y=(0,d.default)(regeneratorRuntime.mark((function e(t){var n,r,a;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=p(),r=n.BuildInfo,a={},(0,f.ar)()?a.iosBundleId=r.packageName:(0,f.as)()?a.androidPackageName=r.packageName:(0,f.at)(t,"operation-not-supported-in-this-environment"),e.next=5,(0,f.av)(t,a);case 5:case"end":return e.stop()}}),e)}))),y.apply(this,arguments)}function b(e){var t=p(),n=t.cordova;return new Promise((function(t){n.plugins.browsertab.isAvailable((function(r){var a=null;r?n.plugins.browsertab.openUrl(e):a=n.InAppBrowser.open(e,(0,f.ap)()?"_blank":"_system","location=yes"),t(a)}))}))}function w(e,t,n){return k.apply(this,arguments)}function k(){return k=(0,d.default)(regeneratorRuntime.mark((function e(t,n,r){var a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return a=p(),i=a.cordova,o=function(){},e.prev=2,e.next=5,new Promise((function(e,a){var u=null;function s(){var t;e();var n=null===(t=i.plugins.browsertab)||void 0===t?void 0:t.close;"function"===typeof n&&n(),"function"===typeof(null===r||void 0===r?void 0:r.close)&&r.close()}function c(){u||(u=window.setTimeout((function(){a((0,f.aw)(t,"redirect-cancelled-by-user"))}),m))}function l(){"visible"===(null===document||void 0===document?void 0:document.visibilityState)&&c()}n.addPassiveListener(s),document.addEventListener("resume",c,!1),(0,f.as)()&&document.addEventListener("visibilitychange",l,!1),o=function(){n.removePassiveListener(s),document.removeEventListener("resume",c,!1),document.removeEventListener("visibilitychange",l,!1),u&&window.clearTimeout(u)}}));case 5:return e.prev=5,o(),e.finish(5);case 8:case"end":return e.stop()}}),e,null,[[2,,5,8]])}))),k.apply(this,arguments)}function I(e){var t,n,r,a,i,o,u,s,c,l,d=p();(0,f.ax)("function"===typeof(null===(t=null===d||void 0===d?void 0:d.universalLinks)||void 0===t?void 0:t.subscribe),e,"invalid-cordova-configuration",{missingPlugin:"cordova-universal-links-plugin-fix"}),(0,f.ax)("undefined"!==typeof(null===(n=null===d||void 0===d?void 0:d.BuildInfo)||void 0===n?void 0:n.packageName),e,"invalid-cordova-configuration",{missingPlugin:"cordova-plugin-buildInfo"}),(0,f.ax)("function"===typeof(null===(i=null===(a=null===(r=null===d||void 0===d?void 0:d.cordova)||void 0===r?void 0:r.plugins)||void 0===a?void 0:a.browsertab)||void 0===i?void 0:i.openUrl),e,"invalid-cordova-configuration",{missingPlugin:"cordova-plugin-browsertab"}),(0,f.ax)("function"===typeof(null===(s=null===(u=null===(o=null===d||void 0===d?void 0:d.cordova)||void 0===o?void 0:o.plugins)||void 0===u?void 0:u.browsertab)||void 0===s?void 0:s.isAvailable),e,"invalid-cordova-configuration",{missingPlugin:"cordova-plugin-browsertab"}),(0,f.ax)("function"===typeof(null===(l=null===(c=null===d||void 0===d?void 0:d.cordova)||void 0===c?void 0:c.InAppBrowser)||void 0===l?void 0:l.open),e,"invalid-cordova-configuration",{missingPlugin:"cordova-plugin-inappbrowser"})}function x(e){return R.apply(this,arguments)}function R(){return R=(0,d.default)(regeneratorRuntime.mark((function e(t){var n,r,a;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=A(t),e.next=3,crypto.subtle.digest("SHA-256",n);case 3:return r=e.sent,a=Array.from(new Uint8Array(r)),e.abrupt("return",a.map((function(e){return e.toString(16).padStart(2,"0")})).join(""));case 6:case"end":return e.stop()}}),e)}))),R.apply(this,arguments)}function A(e){if((0,f.aq)(/[0-9a-zA-Z]+/.test(e),"Can only convert alpha-numeric strings"),"undefined"!==typeof TextEncoder)return(new TextEncoder).encode(e);for(var t=new ArrayBuffer(e.length),n=new Uint8Array(t),r=0;r<e.length;r++)n[r]=e.charCodeAt(r);return n}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var E=20,T=function(e){(0,c.default)(n,e);var t=(0,l.default)(n);function n(){var e;return(0,i.default)(this,n),e=t.apply(this,arguments),e.passiveListeners=new Set,e.initPromise=new Promise((function(t){e.resolveInialized=t})),e}return(0,o.default)(n,[{key:"addPassiveListener",value:function(e){this.passiveListeners.add(e)}},{key:"removePassiveListener",value:function(e){this.passiveListeners.delete(e)}},{key:"resetRedirect",value:function(){this.queuedRedirectEvent=null,this.hasHandledPotentialRedirect=!1}},{key:"onEvent",value:function(e){return this.resolveInialized(),this.passiveListeners.forEach((function(t){return t(e)})),(0,u.default)((0,s.default)(n.prototype),"onEvent",this).call(this,e)}},{key:"initialized",value:function(){var e=(0,d.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.initPromise;case 2:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()}]),n}(f.aA);function S(e,t){var n=arguments.length>2&&void 0!==arguments[2]?arguments[2]:null;return{type:t,eventId:n,urlResponse:null,sessionId:D(),postBody:null,tenantId:e.tenantId,error:(0,f.aw)(e,"no-auth-event")}}function O(e,t){return M()._set(L(e),t)}function P(e){return C.apply(this,arguments)}function C(){return C=(0,d.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,M()._get(L(t));case 2:if(n=e.sent,!n){e.next=6;break}return e.next=6,M()._remove(L(t));case 6:return e.abrupt("return",n);case 7:case"end":return e.stop()}}),e)}))),C.apply(this,arguments)}function N(e,t){var n,r,a=j(t);if(a.includes("/__/auth/callback")){var i=F(a),o=i["firebaseError"]?U(decodeURIComponent(i["firebaseError"])):null,u=null===(r=null===(n=null===o||void 0===o?void 0:o["code"])||void 0===n?void 0:n.split("auth/"))||void 0===r?void 0:r[1],s=u?(0,f.aw)(u):null;return s?{type:e.type,eventId:e.eventId,tenantId:e.tenantId,error:s,urlResponse:null,sessionId:null,postBody:null}:{type:e.type,eventId:e.eventId,tenantId:e.tenantId,sessionId:e.sessionId,urlResponse:a,postBody:null}}return null}function D(){for(var e=[],t="1234567890abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ",n=0;n<E;n++){var r=Math.floor(Math.random()*t.length);e.push(t.charAt(r))}return e.join("")}function M(){return(0,f.ay)(f.b)}function L(e){return(0,f.az)("authEvent",e.config.apiKey,e.name)}function U(e){try{return JSON.parse(e)}catch(t){return null}}function j(e){var t=F(e),n=t["link"]?decodeURIComponent(t["link"]):void 0,r=F(n)["link"],a=t["deep_link_id"]?decodeURIComponent(t["deep_link_id"]):void 0,i=F(a)["link"];return i||a||r||n||e}function F(e){if(!(null===e||void 0===e?void 0:e.includes("?")))return{};var t=e.split("?"),n=(0,a.default)(t),r=(n[0],n.slice(1));return(0,h.querystringDecode)(r.join("?"))}
/**
 * @license
 * Copyright 2021 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var B=500,V=function(){function t(){(0,i.default)(this,t),this._redirectPersistence=f.a,this._shouldInitProactively=!0,this.eventManagers=new Map,this.originValidationPromises={},this._completeRedirectFn=f.aB,this._overrideRedirectResult=f.aC}return(0,o.default)(t,[{key:"_initialize",value:function(){var e=(0,d.default)(regeneratorRuntime.mark((function e(t){var n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return n=t._key(),r=this.eventManagers.get(n),r||(r=new T(t),this.eventManagers.set(n,r),this.attachCallbackListeners(t,r)),e.abrupt("return",r);case 4:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_openPopup",value:function(e){(0,f.at)(e,"operation-not-supported-in-this-environment")}},{key:"_openRedirect",value:function(){var e=(0,d.default)(regeneratorRuntime.mark((function e(t,n,r,a){var i,o,u,s;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return I(t),e.next=3,this._initialize(t);case 3:return i=e.sent,e.next=6,i.initialized();case 6:return i.resetRedirect(),(0,f.aD)(),e.next=10,this._originValidation(t);case 10:return o=S(t,r,a),e.next=13,O(t,o);case 13:return e.next=15,v(t,o,n);case 15:return u=e.sent,e.next=18,b(u);case 18:return s=e.sent,e.abrupt("return",w(t,i,s));case 20:case"end":return e.stop()}}),e,this)})));function t(t,n,r,a){return e.apply(this,arguments)}return t}()},{key:"_isIframeWebStorageSupported",value:function(e,t){throw new Error("Method not implemented.")}},{key:"_originValidation",value:function(e){var t=e._key();return this.originValidationPromises[t]||(this.originValidationPromises[t]=_(e)),this.originValidationPromises[t]}},{key:"attachCallbackListeners",value:function(t,n){var r=p(),a=r.universalLinks,i=r.handleOpenURL,o=r.BuildInfo,u=setTimeout((0,d.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,P(t);case 2:n.onEvent($());case 3:case"end":return e.stop()}}),e)}))),B),s=function(){var e=(0,d.default)(regeneratorRuntime.mark((function e(r){var a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return clearTimeout(u),e.next=3,P(t);case 3:a=e.sent,i=null,a&&(null===r||void 0===r?void 0:r["url"])&&(i=N(a,r["url"])),n.onEvent(i||$());case 7:case"end":return e.stop()}}),e)})));return function(t){return e.apply(this,arguments)}}();"undefined"!==typeof a&&"function"===typeof a.subscribe&&a.subscribe(null,s);var c=i,l="".concat(o.packageName.toLowerCase(),"://");p().handleOpenURL=function(){var t=(0,d.default)(regeneratorRuntime.mark((function t(n){return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:if(n.toLowerCase().startsWith(l)&&s({url:n}),"function"===typeof c)try{c(n)}catch(r){e("error",r," at node_modules/@firebase/auth/dist/esm2017/internal.js:521")}case 2:case"end":return t.stop()}}),t)})));return function(e){return t.apply(this,arguments)}}()}}]),t}(),z=V;function $(){return{type:"unknown",eventId:null,sessionId:null,urlResponse:null,postBody:null,tenantId:null,error:(0,f.aw)("no-auth-event")}}
/**
 * @license
 * Copyright 2017 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function W(e,t){(0,f.aE)(e)._logFramework(t)}t.cordovaPopupRedirectResolver=z}).call(this,n("0de9")["log"])},"2b52":function(e,t,n){var r=n("c657");r.__esModule&&(r=r.default),"string"===typeof r&&(r=[[e.i,r,""]]),r.locals&&(e.exports=r.locals);var a=n("4f06").default;a("6cf03a0e",r,!0,{sourceMap:!1,shadowMode:!1})},"2caf":function(e,t,n){"use strict";n("4ae1"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=u;var r=o(n("7e84")),a=o(n("d967")),i=o(n("99de"));function o(e){return e&&e.__esModule?e:{default:e}}function u(e){var t=(0,a.default)();return function(){var n,a=(0,r.default)(e);if(t){var o=(0,r.default)(this).constructor;n=Reflect.construct(a,arguments,o)}else n=a.apply(this,arguments);return(0,i.default)(this,n)}}},3427:function(e,t,n){"use strict";function r(){throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method.")}Object.defineProperty(t,"__esModule",{value:!0}),t.default=r},3541:function(e,t,n){"use strict";var r=n("4ea4");n("caad"),n("4ec9"),n("d3b7"),n("ac1f"),n("3ca3"),n("5319"),n("ddb0"),Object.defineProperty(t,"__esModule",{value:!0}),t.deleteDB=s,t.openDB=u,Object.defineProperty(t,"unwrap",{enumerable:!0,get:function(){return o.u}}),Object.defineProperty(t,"wrap",{enumerable:!0,get:function(){return o.w}});var a=r(n("5530"));n("96cf");var i=r(n("1da1")),o=n("1136");function u(e,t){var n=arguments.length>2&&void 0!==arguments[2]?arguments[2]:{},r=n.blocked,a=n.upgrade,i=n.blocking,u=n.terminated,s=indexedDB.open(e,t),c=(0,o.w)(s);return a&&s.addEventListener("upgradeneeded",(function(e){a((0,o.w)(s.result),e.oldVersion,e.newVersion,(0,o.w)(s.transaction))})),r&&s.addEventListener("blocked",(function(){return r()})),c.then((function(e){u&&e.addEventListener("close",(function(){return u()})),i&&e.addEventListener("versionchange",(function(){return i()}))})).catch((function(){})),c}function s(e){var t=arguments.length>1&&void 0!==arguments[1]?arguments[1]:{},n=t.blocked,r=indexedDB.deleteDatabase(e);return n&&r.addEventListener("blocked",(function(){return n()})),(0,o.w)(r).then((function(){}))}var c=["get","getKey","getAll","getAllKeys","count"],l=["put","add","delete","clear"],d=new Map;function f(e,t){if(e instanceof IDBDatabase&&!(t in e)&&"string"===typeof t){if(d.get(t))return d.get(t);var n=t.replace(/FromIndex$/,""),r=t!==n,a=l.includes(n);if(n in(r?IDBIndex:IDBObjectStore).prototype&&(a||c.includes(n))){var o=function(){var e=(0,i.default)(regeneratorRuntime.mark((function e(t){var i,o,u,s,c,l,d=arguments;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:for(o=this.transaction(t,a?"readwrite":"readonly"),u=o.store,s=d.length,c=new Array(s>1?s-1:0),l=1;l<s;l++)c[l-1]=d[l];return r&&(u=u.index(c.shift())),e.next=6,Promise.all([(i=u)[n].apply(i,c),a&&o.done]);case 6:return e.abrupt("return",e.sent[0]);case 7:case"end":return e.stop()}}),e,this)})));return function(t){return e.apply(this,arguments)}}();return d.set(t,o),o}}}(0,o.r)((function(e){return(0,a.default)((0,a.default)({},e),{},{get:function(t,n,r){return f(t,n)||e.get(t,n,r)},has:function(t,n){return!!f(t,n)||e.has(t,n)}})}))},"3e6e":function(e,t,n){"use strict";(function(e){var r=n("dbce"),a=n("4ea4");n("c740"),n("caad"),n("c975"),n("a9e3"),n("ac1f"),n("1276"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=void 0,n("96cf");var i=a(n("1da1")),o=(a(n("ff97")),a(n("87ae"))),u=(a(n("1c3c")),n("3a4b")),s=(r(n("48cc")),n("1181"),n("c60c")),c=(n("eaab"),a(n("74ab"))),l=a(n("4187")),d=a(n("55b8"));n("1612");var f="login_back_url",h={name:"Login",mixins:[o.default],components:{"jyf-parser":c.default},data:function(){return{navList:["账号登录"],current:0,account:"",password:"",captcha:"",formItem:1,type:"login",logoUrl:"",keyCode:"",codeUrl:"",codeVal:"",isShowCode:!1,showAgreement:!1,tagStyle:{img:"width:100%;display:block;"},isAgree:!1,agreement:"",appLoginStatus:!1,appUserInfo:null,appleLoginStatus:!1,appleUserInfo:null,appleShow:!1,keyLock:!0,country:l.default,countryShow:!1,areaCode:l.default[0].area_code,email:"",lang:-1}},watch:{formItem:function(e,t){this.disabled=!1,clearInterval(this.runCode),this.text=this.$t("other.get_code"),this.type=1==e?"login":"register"}},onLoad:function(){var e=this;e.navList=[e.$t("login.login_account")],e.text=e.$t("other.get_code"),uni.getSystemInfo({success:function(t){"ios"==t.platform.toLowerCase()&&e.getSystem(t.system)>=13&&(e.appleShow=!0)}});var t=["zh","en","es"];this.lang=t.findIndex((function(e){return e==uni.getStorageSync("locale")}))},beforeCreate:function(){var e={apiKey:"AIzaSyBeNXdEFIi4KXI68W9H4K5i77i7lIiy2r4",authDomain:"dosyu-666666.firebaseapp.com",projectId:"dosyu-666666",storageBucket:"dosyu-666666.appspot.com",messagingSenderId:"548006911406",appId:"1:548006911406:web:f2de51d5a7b0f834ba3c3f",measurementId:"G-X6VP9XJCEV"};d.default.initializeApp(e),window.fbAsyncInit=function(){FB.init({appId:"1197354027768790",cookie:!0,xfbml:!0,version:"v14.0"}),FB.AppEvents.logPageView()},function(e,t,n){var r,a=e.getElementsByTagName(t)[0];e.getElementById(n)||(r=e.createElement(t),r.id=n,r.src="https://connect.facebook.net/en_US/sdk.js",a.parentNode.insertBefore(r,a))}(document,"script","facebook-jssdk")},mounted:function(){var e=this,t=getApp();this.$nextTick((function(){e.logoUrl=t.globalData.login_logo,e.getAgreement()})),uni.$on("update",(function(t){e.logoUrl=t.login_logo}))},onReady:function(){},methods:{login:function(){var t=this,n=new d.default.auth.GoogleAuthProvider;d.default.auth().signInWithPopup(n).then((function(n){e("log",n.additionalUserInfo.profile," at pages/users/login/index.vue:401"),t.onSignInSuccess(n.additionalUserInfo.profile)})).catch((function(t){var n=t.code,r=t.message,a=t.email,i=t.credential;e("log",n,r,a,i," at pages/users/login/index.vue:409")}))},chooseCountry:function(e){this.areaCode=e.area_code},bindPhone:function(){var e=this,t=this;return t.account?!/^1[23456789]\d{9}$/.test(t.account)&&"86"==t.areaCode||!/^\d+$/.test(t.account)&&"86"!=t.areaCode?t.$util.Tips({title:t.$t("login.phone_verify")}):t.captcha?/^[\w\d]+$/i.test(t.captcha)?t.password?t.password.length<6?t.$util.Tips({title:t.$t("other.easy_password")}):t.isAgree?void(0,u.bindPhone)({area_code:t.areaCode,email:t.email,phone:t.account,pwd:t.password,sms_code:t.captcha}).then((function(n){var r,a=t.$Cache.get(f)||"/pages/index/index";t.$Cache.clear(f),t.$store.commit("LOGIN",{token:n.data.token,time:n.data.exp}),t.$store.commit("SETUID",n.data.user.uid),t.$store.commit("UPDATE_USERINFO",n.data.user);var i=["/pages/index/index","/pages/order_addcart/order_addcart","/pages/goods_cate/goods_cate","/pages/user/index"];r=i.includes(e.getPath(a))?"switchTab":"navigateTo","/pages/users/login/index"!==e.getPath(a)?uni[r]({url:a}):uni.switchTab({url:"/pages/index/index"})})):t.$util.Tips({title:t.$t("login.agreement_msg")}):t.$util.Tips({title:t.$t("login.password")}):t.$util.Tips({title:t.$t("login.code_msg")}):t.$util.Tips({title:t.$t("login.code")}):t.$util.Tips({title:t.$t("login.phone")})},onSignInSuccess:function(t){var n=this,r=this;(0,u.loginGoogle)({email:t.email,first_name:t.family_name,last_name:t.given_name,avatar:t.picture,spread:r.$store.state.app.spread||""}).then((function(a){if(e("log",a," at pages/users/login/index.vue:501"),r.email=t.email,200===a.status)if(a.data.user.phone){var i,o=r.$Cache.get(f)||"/pages/index/index";r.$Cache.clear(f),r.$store.commit("LOGIN",{token:a.data.token,time:a.data.exp}),r.$store.commit("SETUID",a.data.user.uid),r.$store.commit("UPDATE_USERINFO",a.data.user);var u=["/pages/index/index","/pages/order_addcart/order_addcart","/pages/goods_cate/goods_cate","/pages/user/index"];if(i=u.includes(n.getPath(o))?"switchTab":"navigateTo","/pages/users/login/index"===n.getPath(o))return void uni.switchTab({url:"/pages/index/index"});uni[i]({url:o})}else r.formItem=0,r.text=self.$t("other.get_code"),r.disabled=!1;else if(400===a.data.status)return r.$util.Tips({title:a.message})})).catch((function(e){return r.$util.Tips({title:e})}))},onSignInError:function(t){e("log","OH NOES",t," at pages/users/login/index.vue:549")},facebookLogin:function(){var t=this;FB.login((function(n){e("log","FB登录"," at pages/users/login/index.vue:555"),e("log",n," at pages/users/login/index.vue:556"),"connected"===n.status?FB.api("/me",(function(n){var r=this;e("log",n," at pages/users/login/index.vue:559"),e("log","Successful login for: "+n.name," at pages/users/login/index.vue:560"),(0,u.loginFacebook)({facebookid:n.id,nickname:n.name,spread:t.$store.state.app.spread||""}).then((function(n){if(e("log",n," at pages/users/login/index.vue:567"),200===n.status)if(n.data.user.phone){var a,i=t.$Cache.get(f)||"/pages/index/index";t.$Cache.clear(f),t.$store.commit("LOGIN",{token:n.token,time:n.exp}),t.$store.commit("SETUID",n.user.uid),t.$store.commit("UPDATE_USERINFO",n.user);var o=["/pages/index/index","/pages/order_addcart/order_addcart","/pages/goods_cate/goods_cate","/pages/user/index"];if(a=o.includes(r.getPath(i))?"switchTab":"navigateTo","/pages/users/login/index"===r.getPath(i))return void uni.switchTab({url:"/pages/index/index"});uni[a]({url:i})}else t.formItem=0,t.text=self.$t("other.get_code"),t.disabled=!1;else if(400===n.data.status)return t.$util.Tips({title:n.message})})).catch((function(e){return t.$util.Tips({title:e})}))})):e("log","该用户没有登录"," at pages/users/login/index.vue:614")}),{scope:"public_profile,email"})},getSystem:function(e){if(-1===e.indexOf("iOS"))return e;var t=e.split(" ")[1];return t.indexOf(".")?Number(t.split(".")[0]):Number(t)},appleLogin:function(){var t=this;this.account="",this.captcha="",uni.showLoading({title:t.$t("login.login")+t.$t("other.in")}),uni.login({provider:t.$t("other.apple"),timeout:1e4,success:function(e){uni.getUserInfo({provider:"apple",success:function(e){t.appleUserInfo=e.userInfo,t.appleLoginApi()},fail:function(){uni.showToast({title:t.$t("other.failed_to_get_user_information"),icon:"none",duration:2e3})},complete:function(){uni.hideLoading()}})},fail:function(t){e("log",t," at pages/users/login/index.vue:664")}})},appleLoginApi:function(){var t=this,n=this;appleAppAuth({openId:n.appleUserInfo.openId,nickname:(n.appleUserInfo.fullName.familyName||"")+(n.appleUserInfo.fullName.giveName||"")}).then((function(e){var r,a=e.data,i=n.$Cache.get(f)||"/pages/index/index";n.$Cache.clear(f),n.$store.commit("LOGIN",{token:a.token,time:a.exp}),n.$store.commit("SETUID",a.user.uid),n.$store.commit("UPDATE_USERINFO",a.user);var o=["/pages/index/index","/pages/order_addcart/order_addcart","/pages/goods_cate/goods_cate","/pages/user/index"];r=o.includes(t.getPath(i))?"switchTab":"navigateTo","/pages/users/login/index"!==t.getPath(i)?uni[r]({url:i}):uni.switchTab({url:"/pages/index/index"})})).catch((function(t){uni.showModal({title:n.$t("user.tips"),content:n.$t("other.error_message")+"".concat(t),success:function(t){t.confirm?e("log","用户点击确定"," at pages/users/login/index.vue:708"):t.cancel&&e("log","用户点击取消"," at pages/users/login/index.vue:710")}})}))},wxLogin:function(){var e=this;this.account="",this.captcha="",uni.showLoading({title:e.$t("login.login")+e.$t("other.in")}),uni.login({provider:"weixin",success:function(t){uni.getUserInfo({provider:"weixin",success:function(t){e.appUserInfo=t.userInfo,e.wxLoginApi()},fail:function(){uni.showToast({title:that.$t("other.failed_to_get_user_information"),icon:"none",duration:2e3})},complete:function(){uni.hideLoading()}})},fail:function(t){uni.showToast({title:e.$t("other.login_failed"),icon:"none",duration:2e3})}})},wxLoginApi:function(){var t=this,n=this;wechatAppAuth({userInfo:n.appUserInfo,phone:this.account,code:this.captcha}).then((function(e){var r,a=e.data,i=n.$Cache.get(f)||"/pages/index/index";n.$Cache.clear(f),n.$store.commit("LOGIN",{token:a.token,time:a.exp}),n.$store.commit("SETUID",a.user.uid),n.$store.commit("UPDATE_USERINFO",a.user);var o=["/pages/index/index","/pages/order_addcart/order_addcart","/pages/goods_cate/goods_cate","/pages/user/index"];r=o.includes(t.getPath(i))?"switchTab":"navigateTo","/pages/users/login/index"!==t.getPath(i)?uni[r]({url:i}):uni.switchTab({url:"/pages/index/index"})})).catch((function(t){uni.showModal({title:n.$t("user.tips"),content:n.$t("other.error_message")+"".concat(t),success:function(t){t.confirm?e("log","用户点击确定"," at pages/users/login/index.vue:795"):t.cancel&&e("log","用户点击取消"," at pages/users/login/index.vue:797")}})}))},getAgreement:function(){var e=this;(0,u.getAgreementApi)("sys_user_agree").then((function(t){e.agreement=t.data.sys_user_agree}))},getCode:function(){var e=this;(0,u.getCodeApi)().then((function(t){e.keyCode=t.data.key})).catch((function(t){e.$util.Tips({title:t})}))},getLogoImage:function(){var e=this;return(0,i.default)(regeneratorRuntime.mark((function t(){var n;return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:n=e,(0,s.getLogo)(2).then((function(e){n.logoUrl=e.data.logo_url}));case 2:case"end":return t.stop()}}),t)})))()},loginMobile:function(){var e=this;return(0,i.default)(regeneratorRuntime.mark((function t(){var n;return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:if(n=e,n.account){t.next=3;break}return t.abrupt("return",n.$util.Tips({title:n.$t("login.phone")}));case 3:if(/^\d+$/.test(n.account)){t.next=5;break}return t.abrupt("return",n.$util.Tips({title:n.$t("login.phone_verify")}));case 5:if(n.captcha){t.next=7;break}return t.abrupt("return",n.$util.Tips({title:n.$t("login.code")}));case 7:if(/^[\w\d]+$/i.test(n.captcha)){t.next=9;break}return t.abrupt("return",n.$util.Tips({title:n.$t("login.code_msg")}));case 9:if(n.isAgree){t.next=11;break}return t.abrupt("return",n.$util.Tips({title:n.$t("login.agreement_msg")}));case 11:(0,u.loginMobile)({phone:n.account,sms_code:n.captcha,spread:n.$Cache.get("spread")}).then((function(t){var r,a=t.data,i=n.$Cache.get(f)||"/pages/index/index";n.$Cache.clear(f),n.$store.commit("LOGIN",{token:a.token,time:a.exp}),n.$store.commit("SETUID",a.user.uid),n.$store.commit("UPDATE_USERINFO",a.user);var o=["/pages/index/index","/pages/order_addcart/order_addcart","/pages/goods_cate/goods_cate","/pages/user/index"];r=o.includes(e.getPath(i))?"switchTab":"navigateTo","/pages/users/login/index"!==e.getPath(i)?uni[r]({url:i}):uni.switchTab({url:"/pages/index/index"})})).catch((function(e){n.$util.Tips({title:e})}));case 12:case"end":return t.stop()}}),t)})))()},register:function(){var e=this;return(0,i.default)(regeneratorRuntime.mark((function t(){var n;return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:if(n=e,n.account){t.next=3;break}return t.abrupt("return",n.$util.Tips({title:n.$t("other.input_email")}));case 3:if(/^\w+((-\w+)|(\.\w+))*\@[A-Za-z0-9]+((\.|-)[A-Za-z0-9]+)*\.[A-Za-z0-9]+$/.test(n.account)){t.next=5;break}return t.abrupt("return",n.$util.Tips({title:n.$t("other.email_verify")}));case 5:if(n.captcha){t.next=7;break}return t.abrupt("return",n.$util.Tips({title:n.$t("login.code")}));case 7:if(/^[\w\d]+$/i.test(n.captcha)){t.next=9;break}return t.abrupt("return",n.$util.Tips({title:n.$t("login.code_msg")}));case 9:if(n.isAgree){t.next=11;break}return t.abrupt("return",n.$util.Tips({title:n.$t("login.agreement_msg")}));case 11:(0,u.emailRegister)({email:n.account,sms_code:n.captcha,spread:n.$store.state.app.spread||""}).then((function(e){if(e.data.user.phone)return n.$util.Tips({title:n.$t("other.register_email")});n.formItem=3,n.email=n.account,n.account="",n.captcha="",n.text=self.$t("other.get_code"),n.disabled=!1})).catch((function(e){n.$util.Tips({title:e})}));case 12:case"end":return t.stop()}}),t)})))()},code:function(){var e=this;return(0,i.default)(regeneratorRuntime.mark((function t(){var n;return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:if(n=e,n.account){t.next=3;break}return t.abrupt("return",n.$util.Tips({title:2==n.formItem?n.$t("other.input_email"):n.$t("home.phone_msg")}));case 3:if(2!=n.formItem||/^\w+((-\w+)|(\.\w+))*\@[A-Za-z0-9]+((\.|-)[A-Za-z0-9]+)*\.[A-Za-z0-9]+$/.test(n.account)){t.next=5;break}return t.abrupt("return",n.$util.Tips({title:n.$t("other.email_verify")}));case 5:if(3!=n.formItem){t.next=8;break}if((/^1[23456789]\d{9}$/.test(n.account)||"86"!=n.areaCode)&&(/^\d+$/.test(n.account)||"86"==n.areaCode)){t.next=8;break}return t.abrupt("return",n.$util.Tips({title:n.$t("home.phone_msg_err")}));case 8:if(t.t0=2==n.formItem,!t.t0){t.next=12;break}return t.next=12,(0,u.emailVerify)({email:n.account}).then((function(e){n.sendCode()}));case 12:if(t.t1=3==n.formItem,!t.t1){t.next=16;break}return t.next=16,(0,u.registerVerify)({phone:n.account,type:"binding",area_code:n.areaCode}).then((function(e){n.sendCode()}));case 16:case"end":return t.stop()}}),t)})))()},getcaptcha:function(){var e=this;(0,u.getCaptcha)().then((function(t){e.codeUrl=t.data.captcha})),e.isShowCode=!0},navTap:function(e){this.current=e},getPath:function(t){return-1!=t.indexOf("?")&&(t=t.split("?")[0],e("log",t," at pages/users/login/index.vue:1012")),t},submit:function(){var e=this;return(0,i.default)(regeneratorRuntime.mark((function t(){var n;return regeneratorRuntime.wrap((function(t){while(1)switch(t.prev=t.next){case 0:if(n=e,n.account){t.next=3;break}return t.abrupt("return",n.$util.Tips({title:n.$t("other.account")}));case 3:if(n.password){t.next=5;break}return t.abrupt("return",n.$util.Tips({title:n.$t("login.password")}));case 5:if(n.isAgree){t.next=7;break}return t.abrupt("return",n.$util.Tips({title:n.$t("login.agreement_msg")}));case 7:(0,u.loginH5)({account:n.account,password:n.password,spread:n.$Cache.get("spread")}).then((function(t){var r,a=t.data,i=n.$Cache.get(f)||"/pages/index/index";n.$Cache.clear(f),n.$store.commit("LOGIN",{token:a.token,time:a.exp}),n.$store.commit("SETUID",a.user.uid),n.$store.commit("UPDATE_USERINFO",a.user);var o=["/pages/index/index","/pages/order_addcart/order_addcart","/pages/goods_cate/goods_cate","/pages/user/index"];r=o.includes(e.getPath(i))?"switchTab":"navigateTo","/pages/users/login/index"!==e.getPath(i)?uni[r]({url:i}):uni.switchTab({url:"/pages/index/index"})})).catch((function(e){n.$util.Tips({title:e})}));case 8:case"end":return t.stop()}}),t)})))()}}};t.default=h}).call(this,n("0de9")["log"])},4187:function(e,t,n){"use strict";Object.defineProperty(t,"__esModule",{value:!0}),t.default=void 0;var r=[{area_code:"+52",country_id:110,name_cn:"墨西哥",name_en:"Mexico",name_es:"México"},{area_code:"+86",country_id:37,name_cn:"中国大陆",name_en:"China",name_es:"China"},{area_code:"+852",country_id:71,name_cn:"中国香港",name_en:"Hong Kong (China)",name_es:"Hong Kong (China)"},{area_code:"+853",country_id:500,name_cn:"中国澳门",name_en:"Macao (China)",name_es:"Macao (China)"},{area_code:"+886",country_id:169,name_cn:"中国台湾",name_en:"Taiwan (China)",name_es:"Taiwan (China)"},{area_code:"+355",country_id:3,name_cn:"阿尔巴尼亚",name_en:"Albania",name_es:"Albania"},{area_code:"+213",country_id:4,name_cn:"阿尔及利亚",name_en:"Algeria",name_es:"Argelia"},{area_code:"+376",country_id:5,name_cn:"安道尔共和国",name_en:"Andorra",name_es:"Andorra"},{area_code:"+244",country_id:1,name_cn:"安哥拉",name_en:"Angola",name_es:"Angola"},{area_code:"+1264",country_id:6,name_cn:"安圭拉岛",name_en:"Anguilla",name_es:"Anguila"},{area_code:"+1268",country_id:7,name_cn:"安提瓜和巴布达",name_en:"Antigua and Barbuda",name_es:"Antigua y Barbuda"},{area_code:"+54",country_id:8,name_cn:"阿根廷",name_en:"Argentina",name_es:"Argentina"},{area_code:"+297",country_id:194,name_cn:"阿鲁巴",name_en:"Aruba",name_es:"Aruba"},{area_code:"+247",country_id:10,name_cn:"阿森松",name_en:"Ascension",name_es:"Ascensión"},{area_code:"+61",country_id:11,name_cn:"澳大利亚",name_en:"Australia",name_es:"Australia"},{area_code:"+672",country_id:195,name_cn:"澳大利亚海外领地",name_en:"Australianoverseasterritories",name_es:"Territorio australiano de ultramar"},{area_code:"+43",country_id:12,name_cn:"奥地利",name_en:"Austria",name_es:"Austria"},{area_code:"+994",country_id:13,name_cn:"阿塞拜疆",name_en:"Azerbaijan",name_es:"Azerbaiyán"},{area_code:"+20",country_id:49,name_cn:"埃及",name_en:"Egypt",name_es:"Egipto"},{area_code:"+372",country_id:51,name_cn:"爱沙尼亚",name_en:"Estonia",name_es:"Estonia"},{area_code:"+251",country_id:52,name_cn:"埃塞俄比亚",name_en:"Ethiopia",name_es:"Etiopía"},{area_code:"+353",country_id:78,name_cn:"爱尔兰",name_en:"Ireland",name_es:"Irlanda"},{area_code:"+968",country_id:128,name_cn:"阿曼",name_en:"Oman",name_es:"Omán"},{area_code:"+971",country_id:181,name_cn:"阿拉伯联合酋长国",name_en:"United Arab Emirates",name_es:"Emiratos Árabes Unidos"},{area_code:"+1242",country_id:14,name_cn:"巴哈马",name_en:"Bahamas",name_es:"Bahamas"},{area_code:"+973",country_id:15,name_cn:"巴林",name_en:"Bahrain",name_es:"Bahrein"},{area_code:"+1246",country_id:17,name_cn:"巴巴多斯",name_en:"Barbados",name_es:"Barbados"},{area_code:"+32",country_id:19,name_cn:"比利时",name_en:"Belgium",name_es:"Bélgica"},{area_code:"+501",country_id:20,name_cn:"伯利兹",name_en:"Belize",name_es:"Belice"},{area_code:"+229",country_id:21,name_cn:"贝宁",name_en:"Benin",name_es:"Benin"},{area_code:"+1441",country_id:22,name_cn:"百慕大群岛",name_en:"Bermuda",name_es:"Bermudas"},{area_code:"+975",country_id:196,name_cn:"不丹",name_en:"Bhutan",name_es:"Bhután"},{area_code:"+387",country_id:197,name_cn:"波斯尼亚和黑塞哥维那",name_en:"BosniaandHerzegovina",name_es:"Bosnia y Herzegovina"},{area_code:"+267",country_id:24,name_cn:"博茨瓦纳",name_en:"Botswana",name_es:"Botswana"},{area_code:"+55",country_id:25,name_cn:"巴西",name_en:"Brazil",name_es:"Brasil"},{area_code:"+359",country_id:27,name_cn:"保加利亚",name_en:"Bulgaria",name_es:"China"},{area_code:"+226",country_id:28,name_cn:"布基纳法索",name_en:"Burkina Faso",name_es:"Burkina Faso"},{area_code:"+257",country_id:30,name_cn:"布隆迪",name_en:"Burundi",name_es:"Burundi"},{area_code:"+855",country_id:85,name_cn:"柬埔寨",name_en:"Cambodia",name_es:"Camboya"},{area_code:"+253",country_id:46,name_cn:"吉布提",name_en:"Djibouti",name_es:"Djibouti"},{area_code:"+354",country_id:73,name_cn:"冰岛",name_en:"Iceland",name_es:"Islandia"},{area_code:"+970",country_id:219,name_cn:"巴勒斯坦",name_en:"Palestine",name_es:"Palestina"},{area_code:"+507",country_id:130,name_cn:"巴拿马",name_en:"Panama",name_es:"Panamá"},{area_code:"+675",country_id:131,name_cn:"巴布亚新几内亚",name_en:"Papua New Cuinea",name_es:"Papua Nueva Guinea"},{area_code:"+595",country_id:132,name_cn:"巴拉圭",name_en:"Paraguay",name_es:"Paraguay"},{area_code:"+51",country_id:133,name_cn:"秘鲁",name_en:"Peru",name_es:"Perú"},{area_code:"+48",country_id:135,name_cn:"波兰",name_en:"Poland",name_es:"Polonia"},{area_code:"+240",country_id:203,name_cn:"赤道几内亚",name_en:"EquatorialGuinea",name_es:"Guinea Ecuatorial"},{area_code:"+49",country_id:60,name_cn:"德国",name_en:"Germany",name_es:"Alemania"},{area_code:"+684",country_id:145,name_cn:"东萨摩亚(美)",name_en:"Samoa Eastern",name_es:"Samoa Oriental (Estados Unidos)"},{area_code:"+228",country_id:173,name_cn:"多哥",name_en:"Togo",name_es:"Togo"},{area_code:"+45",country_id:45,name_cn:"丹麦",name_en:"Denmark",name_es:"Dinamarca"},{area_code:"+1809",country_id:47,name_cn:"多米尼加共和国",name_en:"Dominican Republic",name_es:"República Dominicana"},{area_code:"+670",country_id:202,name_cn:"东帝汶",name_en:"EastTimor",name_es:"Timor Oriental"},{area_code:"+9714",country_id:230,name_cn:"迪拜酋长国",name_en:"Emirate of Dubai",name_es:"Emirato de Dubai"},{area_code:"+291",country_id:204,name_cn:"厄立特里亚",name_en:"Eritrea",name_es:"Eritrea"},{area_code:"+7",country_id:142,name_cn:"俄罗斯",name_en:"Russia",name_es:"Rusia"},{area_code:"+238",country_id:198,name_cn:"佛得角",name_en:"CapeVerde",name_es:"Cabo Verde"},{area_code:"+500",country_id:205,name_cn:"福克兰群岛",name_en:"FalklandIslands",name_es:"Islas Falkland"},{area_code:"+298",country_id:206,name_cn:"法罗群岛",name_en:"FaroeIslands",name_es:"Islas Feroe"},{area_code:"+679",country_id:53,name_cn:"斐济",name_en:"Fiji",name_es:"Fiji"},{area_code:"+358",country_id:54,name_cn:"芬兰",name_en:"Finland",name_es:"Finlandia"},{area_code:"+33",country_id:55,name_cn:"法国",name_en:"France",name_es:"Francia"},{area_code:"+594",country_id:56,name_cn:"法属圭亚那",name_en:"French Guiana",name_es:"Guyana Francesa"},{area_code:"+689",country_id:136,name_cn:"法属玻利尼西亚",name_en:"French Polynesia",name_es:"Polinesia Francesa"},{area_code:"+63",country_id:134,name_cn:"菲律宾",name_en:"Philippines",name_es:"Filipinas"},{area_code:"+379",country_id:227,name_cn:"梵蒂冈城",name_en:"VaticanCity",name_es:"Ciudad del Vaticano"},{area_code:"+57",country_id:38,name_cn:"哥伦比亚",name_en:"Colombia",name_es:"Colombia"},{area_code:"+506",country_id:41,name_cn:"哥斯达黎加",name_en:"Costa Rica",name_es:"Costa Rica"},{area_code:"+220",country_id:58,name_cn:"冈比亚",name_en:"Gambia",name_es:"Gambia"},{area_code:"+995",country_id:59,name_cn:"格鲁吉亚",name_en:"Georgia",name_es:"Georgia"},{area_code:"+299",country_id:207,name_cn:"格陵兰岛",name_en:"Greenland",name_es:"Groenlandia"},{area_code:"+1473",country_id:64,name_cn:"格林纳达",name_en:"Grenada",name_es:"Granada"},{area_code:"+590",country_id:208,name_cn:"瓜德罗普",name_en:"Guadeloupe",name_es:"Guadalupe"},{area_code:"+1671",country_id:65,name_cn:"关岛",name_en:"Guam",name_es:"Guam"},{area_code:"+592",country_id:68,name_cn:"圭亚那",name_en:"Guyana",name_es:"Guyana"},{area_code:"+509",country_id:69,name_cn:"海地",name_en:"Haiti",name_es:"Haití"},{area_code:"+504",country_id:70,name_cn:"洪都拉斯",name_en:"Honduras",name_es:"Honduras"},{area_code:"+82",country_id:88,name_cn:"韩国",name_en:"Korea",name_es:"Corea del Sur"},{area_code:"+382",country_id:215,name_cn:"黑山",name_en:"Montenegro",name_es:"Montenegro"},{area_code:"+599",country_id:120,name_cn:"荷属安的列斯",name_en:"Netheriands Antilles",name_es:"Antillas Neerlandesas"},{area_code:"+31",country_id:121,name_cn:"荷兰",name_en:"Netherlands",name_es:"Países Bajos"},{area_code:"+81",country_id:32,name_cn:"日本",name_en:"Japan",name_es:"Japón"},{area_code:"+1",country_id:32,name_cn:"加拿大",name_en:"Canada",name_es:"Canadá"},{area_code:"+420",country_id:44,name_cn:"捷克",name_en:"Czech Republic",name_es:"República Checa"},{area_code:"+241",country_id:57,name_cn:"加蓬",name_en:"Gabon",name_es:"Gabón"},{area_code:"+233",country_id:61,name_cn:"加纳",name_en:"Ghana",name_es:"Ghana"},{area_code:"+245",country_id:209,name_cn:"几内亚比绍",name_en:"Guinea-Bissau",name_es:"Guinea - Bissau"},{area_code:"+686",country_id:210,name_cn:"基里巴斯",name_en:"Kiribati",name_es:"Kiribati"},{area_code:"+996",country_id:90,name_cn:"吉尔吉斯坦",name_en:"Kyrgyzstan",name_es:"Kirguistán"},{area_code:"+1345",country_id:33,name_cn:"开曼群岛",name_en:"Cayman Islands.",name_es:"Islas Caimán"},{area_code:"+269",country_id:199,name_cn:"科摩罗群岛",name_en:"ComorosIslands",name_es:"Islas Comoras"},{area_code:"+682",country_id:40,name_cn:"库克群岛",name_en:"Cook Islands.",name_es:"Islas Cook"},{area_code:"+385",country_id:200,name_cn:"克罗地亚",name_en:"Croatia",name_es:"Croacia"},{area_code:"+254",country_id:87,name_cn:"肯尼亚",name_en:"Kenya",name_es:"Kenya"},{area_code:"+965",country_id:89,name_cn:"科威特",name_en:"Kuwait",name_es:"Kuwait"},{area_code:"+974",country_id:139,name_cn:"卡塔尔",name_en:"Qatar",name_es:"Qatar"},{area_code:"+856",country_id:91,name_cn:"老挝",name_en:"Laos",name_es:"Laos"},{area_code:"+371",country_id:92,name_cn:"拉脱维亚",name_en:"Latvia",name_es:"Letonia"},{area_code:"+266",country_id:94,name_cn:"莱索托",name_en:"Lesotho",name_es:"Lesotho"},{area_code:"+423",country_id:97,name_cn:"列支敦士登",name_en:"Liechtenstein",name_es:"Liechtenstein"},{area_code:"+370",country_id:98,name_cn:"立陶宛",name_en:"Lithuania",name_es:"Lituania"},{area_code:"+352",country_id:99,name_cn:"卢森堡",name_en:"Luxembourg",name_es:"Luxemburgo"},{area_code:"+262",country_id:140,name_cn:"留尼旺",name_en:"Reunion",name_es:"Reunión"},{area_code:"+40",country_id:141,name_cn:"罗马尼亚",name_en:"Romania",name_es:"Rumania"},{area_code:"+250",country_id:220,name_cn:"卢旺达",name_en:"Rwanda",name_es:"Rwanda"},{area_code:"+1",country_id:"",name_cn:"美国",name_en:"Amerancra",name_es:"Estados Unidos"},{area_code:"+389",country_id:211,name_cn:"马其顿",name_en:"Macedonia",name_es:"Macedonia"},{area_code:"+261",country_id:101,name_cn:"马达加斯加",name_en:"Madagascar",name_es:"Madagascar"},{area_code:"+265",country_id:102,name_cn:"马拉维",name_en:"Malawi",name_es:"Malawi"},{area_code:"+60",country_id:103,name_cn:"马来西亚",name_en:"Malaysia",name_es:"Malasia"},{area_code:"+960",country_id:104,name_cn:"马尔代夫",name_en:"Maldives",name_es:"Maldivas"},{area_code:"+223",country_id:105,name_cn:"马里",name_en:"Mali",name_es:"Malí"},{area_code:"+356",country_id:106,name_cn:"马耳他",name_en:"Malta"},{area_code:"+223",country_id:107,name_cn:"马里亚那群岛",name_en:"Marshall Islands",name_es:"Islas Marianas"},{area_code:"+692",country_id:212,name_cn:"马绍尔群岛",name_en:"MarshallIslands",name_es:"Islas Marshall"},{area_code:"+596",country_id:108,name_cn:"马提尼克",name_en:"Martinique",name_es:"Martinica"},{area_code:"+222",country_id:213,name_cn:"毛里塔尼亚",name_en:"Mauritania",name_es:"Mauritania"},{area_code:"+230",country_id:109,name_cn:"毛里求斯",name_en:"Mauritius",name_es:"Mauricio"},{area_code:"+691",country_id:214,name_cn:"密克罗尼西亚",name_en:"Micronesia",name_es:"Micronesia"},{area_code:"+373",country_id:111,name_cn:"摩尔多瓦",name_en:"Moldova",name_es:"Moldova"},{area_code:"+377",country_id:112,name_cn:"摩纳哥",name_en:"Monaco",name_es:"Mónaco"},{area_code:"+976",country_id:113,name_cn:"蒙古",name_en:"Mongolia",name_es:"Mongolia"},{area_code:"+1664",country_id:114,name_cn:"蒙特塞拉特岛",name_en:"Montserrat",name_es:"Montserrat"},{area_code:"+212",country_id:115,name_cn:"摩洛哥",name_en:"Morocco",name_es:"Marruecos"},{area_code:"+258",country_id:116,name_cn:"莫桑比克",name_en:"Mozambique",name_es:"Mozambique"},{area_code:"+264",country_id:117,name_cn:"纳米比亚",name_en:"Namibia",name_es:"Namibia"},{area_code:"+674",country_id:118,name_cn:"瑙鲁",name_en:"Nauru",name_es:"Nauru"},{area_code:"+977",country_id:119,name_cn:"尼泊尔",name_en:"Nepal",name_es:"Nepal"},{area_code:"+227",country_id:124,name_cn:"尼日尔",name_en:"Niger",name_es:"Níger"},{area_code:"+234",country_id:125,name_cn:"尼日利亚",name_en:"Nigeria",name_es:"Nigeria"},{area_code:"+683",country_id:217,name_cn:"纽埃岛",name_en:"Niue",name_es:"Niue"},{area_code:"+47",country_id:127,name_cn:"挪威",name_en:"Norway",name_es:"Noruega"},{area_code:"+27",country_id:158,name_cn:"南非",name_en:"South Africa",name_es:"Sudáfrica"},{area_code:"+338",country_id:189,name_cn:"南斯拉夫",name_en:"Yugoslavia",name_es:"Yugoslavia"},{area_code:"+680",country_id:218,name_cn:"帕劳",name_en:"Palau",name_es:"Palau"},{area_code:"+351",country_id:137,name_cn:"葡萄牙",name_en:"Portugal",name_es:"Portugal"},{area_code:"+1",country_id:138,name_cn:"波多黎各",name_en:"Puerto Rico",name_es:"Puerto Rico"},{area_code:"+46",country_id:166,name_cn:"瑞典",name_en:"Sweden",name_es:"Suecia"},{area_code:"+41",country_id:167,name_cn:"瑞士",name_en:"Switzerland",name_es:"Suiza"},{area_code:"+357",country_id:43,name_cn:"塞浦路斯",name_en:"Cyprus",name_es:"Chipre"},{area_code:"+503",country_id:50,name_cn:"萨尔瓦多",name_en:"El Salvador",name_es:"El Salvador"},{area_code:"+7",country_id:86,name_cn:"哈萨克斯坦",name_en:"Kazakstan",name_es:"Kazajstán"},{area_code:"+1758",country_id:143,name_cn:"圣卢西亚",name_en:"Saint Lueia",name_es:"Santa Lucía"},{area_code:"+1784",country_id:144,name_cn:"圣文森特岛",name_en:"Saint Vincent",name_es:"Isla San Vicente"},{area_code:"+508",country_id:222,name_cn:"圣皮埃尔和密克隆群岛",name_en:"SaintPierreandMiquelon",name_es:"San Pedro y Miquelón"},{area_code:"+378",country_id:147,name_cn:"圣马力诺",name_en:"San Marino",name_es:"San Marino"},{area_code:"+239",country_id:148,name_cn:"圣多美和普林西比",name_en:"Sao Tome and Principe",name_es:"Santo Tomé y Príncipe"},{area_code:"+966",country_id:149,name_cn:"沙特阿拉伯",name_en:"Saudi Arabia",name_es:"Arabia Saudita"},{area_code:"+221",country_id:150,name_cn:"塞内加尔",name_en:"Senegal",name_es:"Senegal"},{area_code:"+381",country_id:223,name_cn:"塞尔维亚",name_en:"Serbia",name_es:"Serbia"},{area_code:"+248",country_id:151,name_cn:"塞舌尔",name_en:"Seychelles",name_es:"Seychelles"},{area_code:"+232",country_id:152,name_cn:"塞拉利昂",name_en:"Sierra Leone",name_es:"Sierra Leona"},{area_code:"+421",country_id:154,name_cn:"斯洛伐克",name_en:"Slovakia",name_es:"Eslovaquia"},{area_code:"+386",country_id:155,name_cn:"斯洛文尼亚",name_en:"Slovenia",name_es:"Eslovenia"},{area_code:"+677",country_id:156,name_cn:"所罗门群岛",name_en:"Solomon Islands",name_es:"Islas Salomón"},{area_code:"+94",country_id:160,name_cn:"斯里兰卡",name_en:"Sri Lanka",name_es:"Sri Lanka"},{area_code:"+290",country_id:221,name_cn:"圣赫勒拿岛",name_en:"St.Helena",name_es:"Santa Elena"},{area_code:"+1758",country_id:161,name_cn:"圣卢西亚",name_en:"St.Lucia",name_es:"Santa Lucía"},{area_code:"+1784",country_id:162,name_cn:"圣文森特",name_en:"St.Vincent",name_es:"San Vicente y las Granadinas"},{area_code:"+597",country_id:164,name_cn:"苏里南",name_en:"Suriname",name_es:"Suriname"},{area_code:"+268",country_id:165,name_cn:"斯威士兰",name_en:"Swaziland",name_es:"Swazilandia"},{area_code:"+992",country_id:170,name_cn:"塔吉克斯坦",name_en:"Tajikstan",name_es:"Tayikistán"},{area_code:"+255",country_id:171,name_cn:"坦桑尼亚",name_en:"Tanzania",name_es:"Tanzania"},{area_code:"+66",country_id:172,name_cn:"泰国",name_en:"Thailand",name_es:"Tailandia"},{area_code:"+690",country_id:224,name_cn:"托克劳群岛",name_en:"Tokelau",name_es:"Islas Tokelau"},{area_code:"+676",country_id:174,name_cn:"汤加",name_en:"Tonga",name_es:"Tonga"},{area_code:"+1868",country_id:175,name_cn:"特立尼达和多巴哥",name_en:"Trinidad and Tobago",name_es:"Trinidad y Tabago"},{area_code:"+216",country_id:176,name_cn:"突尼斯",name_en:"Tunisia",name_es:"Túnez"},{area_code:"+90",country_id:177,name_cn:"土耳其",name_en:"Turkey",name_es:"Turquía"},{area_code:"+993",country_id:178,name_cn:"土库曼斯坦",name_en:"Turkmenistan",name_es:"Turkmenistán"},{area_code:"+688",country_id:225,name_cn:"图瓦卢",name_en:"Tuvalu",name_es:"Tuvalu"},{area_code:"+673",country_id:26,name_cn:"文莱",name_en:"Brunei",name_es:"Brunei"},{area_code:"+502",country_id:66,name_cn:"危地马拉",name_en:"Guatemala",name_es:"Guatemala"},{area_code:"+256",country_id:179,name_cn:"乌干达",name_en:"Uganda",name_es:"Uganda"},{area_code:"+380",country_id:180,name_cn:"乌克兰",name_en:"Ukraine",name_es:"Ucrania"},{area_code:"+598",country_id:184,name_cn:"乌拉圭",name_en:"Uruguay",name_es:"Uruguay"},{area_code:"+998",country_id:185,name_cn:"乌兹别克斯坦",name_en:"Uzbekistan",name_es:"Uzbekistán"},{area_code:"+678",country_id:226,name_cn:"瓦努阿图",name_en:"Vanuatu",name_es:"Vanuatu"},{area_code:"+58",country_id:186,name_cn:"委内瑞拉",name_en:"Venezuela",name_es:"Venezuela"},{area_code:"+681",country_id:228,name_cn:"瓦利斯和富图纳",name_en:"WallisandFutuna",name_es:"Wallis y Futuna"},{area_code:"+30",country_id:63,name_cn:"希腊",name_en:"Greece",name_es:"Grecia"},{area_code:"+36",country_id:72,name_cn:"匈牙利",name_en:"Hungary",name_es:"Hungría"},{area_code:"+64",country_id:122,name_cn:"新西兰",name_en:"New Zealand",name_es:"Nueva Zelanda"},{area_code:"+687",country_id:216,name_cn:"新喀里多尼亚",name_en:"NewCaledonia",name_es:"Nueva Caledonia"},{area_code:"+505",country_id:123,name_cn:"尼加拉瓜",name_en:"Nicaragua",name_es:"Nicaragua"},{area_code:"+685",country_id:146,name_cn:"西萨摩亚",name_en:"Samoa Western",name_es:"Samoa Occidental"},{area_code:"+65",country_id:153,name_cn:"新加坡",name_en:"Singapore",name_es:"Singapur"},{area_code:"+34",country_id:159,name_cn:"西班牙",name_en:"Spain",name_es:"España"},{area_code:"+374",country_id:9,name_cn:"亚美尼亚",name_en:"Armenia",name_es:"Armenia"},{area_code:"+1284",country_id:229,name_cn:"英属维尔京群岛",name_en:"British Virgin Islands",name_es:"Islas Vírgenes Británicas"},{area_code:"+56",country_id:36,name_cn:"智利",name_en:"Chile",name_es:"Chile"},{area_code:"+350",country_id:62,name_cn:"直布罗陀",name_en:"Gibraltar",name_es:"Gibraltar"},{area_code:"+243",country_id:192,name_cn:"扎伊尔",name_en:"Zaire",name_es:"Zaire"},{area_code:"+260",country_id:193,name_cn:"赞比亚",name_en:"Zambia",name_es:"Zambia"}];t.default=r},4478:function(e,t,n){"use strict";n("4ae1"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=o;var r=i(n("b380")),a=i(n("d967"));function i(e){return e&&e.__esModule?e:{default:e}}function o(e,n,i){return(0,a.default)()?t.default=o=Reflect.construct:t.default=o=function(e,t,n){var a=[null];a.push.apply(a,t);var i=Function.bind.apply(e,a),o=new i;return n&&(0,r.default)(o,n.prototype),o},o.apply(null,arguments)}},"45eb":function(e,t,n){"use strict";n("e439"),n("5d41"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=i;var r=a(n("5d34"));function a(e){return e&&e.__esModule?e:{default:e}}function i(e,n,a){return"undefined"!==typeof Reflect&&Reflect.get?t.default=i=Reflect.get:t.default=i=function(e,t,n){var a=(0,r.default)(e,t);if(a){var i=Object.getOwnPropertyDescriptor(a,t);return i.get?i.get.call(n):i.value}},i(e,n,a||e)}},"48cc":function(e,t,n){"use strict";function r(e){var t=/(^[1-9]([0-9]+)?(\.[0-9]{1,2})?$)|(^(0){1}$)|(^[0-9]\.[0-9]([0-9])?$)/;return!!t.test(e)}function a(e){var t=/^1(3|4|5|6|7|8|9)\d{9}$/;return!!t.test(e)}function i(e){var t=/^([a-zA-Z0-9]+[_|\_|\.]?)*[a-zA-Z0-9]+@([a-zA-Z0-9]+[_|\_|\.]?)*[a-zA-Z0-9]+\.[a-zA-Z]{2,3}$/;return!!t.test(e)}Object.defineProperty(t,"__esModule",{value:!0}),t.isMoney=r,t.checkPhone=a,t.isEmailAvailable=i},4980:function(e,t,n){"use strict";var r=n("4ea4");n("99af"),n("4de4"),n("7db0"),n("a630"),n("d81d"),n("fb6a"),n("45fc"),n("4ec9"),n("d3b7"),n("ac1f"),n("3ca3"),n("466d"),n("ddb0"),Object.defineProperty(t,"__esModule",{value:!0}),t._addComponent=Y,t._addOrOverwriteComponent=X,t._clearComponents=te,t._getProvider=Q,t._registerComponent=Z,t._removeServiceInstance=ee,t.deleteApp=ce,t.getApp=ue,t.getApps=se,t.initializeApp=oe,t.onLog=fe,t.registerVersion=de,t.setLogLevel=he,Object.defineProperty(t,"FirebaseError",{enumerable:!0,get:function(){return p.FirebaseError}}),t._components=t._apps=t._DEFAULT_ENTRY_NAME=t.SDK_VERSION=void 0;var a=r(n("2909"));n("96cf");var i,o,u=r(n("1da1")),s=r(n("b85c")),c=r(n("ade3")),l=r(n("d4ec")),d=r(n("bee2")),f=n("ebd1"),h=n("7646"),p=n("0ab9"),m=n("3541"),v=function(){function e(t){(0,l.default)(this,e),this.container=t}return(0,d.default)(e,[{key:"getPlatformInfoString",value:function(){var e=this.container.getProviders();return e.map((function(e){if(g(e)){var t=e.getImmediate();return"".concat(t.library,"/").concat(t.version)}return null})).filter((function(e){return e})).join(" ")}}]),e}();function g(e){var t=e.getComponent();return"VERSION"===(null===t||void 0===t?void 0:t.type)}var _="@firebase/app",y="0.7.28",b=new h.Logger("@firebase/app"),w="@firebase/app-compat",k="@firebase/analytics-compat",I="@firebase/analytics",x="@firebase/app-check-compat",R="@firebase/app-check",A="@firebase/auth",E="@firebase/auth-compat",T="@firebase/database",S="@firebase/database-compat",O="@firebase/functions",P="@firebase/functions-compat",C="@firebase/installations",N="@firebase/installations-compat",D="@firebase/messaging",M="@firebase/messaging-compat",L="@firebase/performance",U="@firebase/performance-compat",j="@firebase/remote-config",F="@firebase/remote-config-compat",B="@firebase/storage",V="@firebase/storage-compat",z="@firebase/firestore",$="@firebase/firestore-compat",W="firebase",H="9.9.0",G="[DEFAULT]";t._DEFAULT_ENTRY_NAME=G;var q=(i={},(0,c.default)(i,_,"fire-core"),(0,c.default)(i,w,"fire-core-compat"),(0,c.default)(i,I,"fire-analytics"),(0,c.default)(i,k,"fire-analytics-compat"),(0,c.default)(i,R,"fire-app-check"),(0,c.default)(i,x,"fire-app-check-compat"),(0,c.default)(i,A,"fire-auth"),(0,c.default)(i,E,"fire-auth-compat"),(0,c.default)(i,T,"fire-rtdb"),(0,c.default)(i,S,"fire-rtdb-compat"),(0,c.default)(i,O,"fire-fn"),(0,c.default)(i,P,"fire-fn-compat"),(0,c.default)(i,C,"fire-iid"),(0,c.default)(i,N,"fire-iid-compat"),(0,c.default)(i,D,"fire-fcm"),(0,c.default)(i,M,"fire-fcm-compat"),(0,c.default)(i,L,"fire-perf"),(0,c.default)(i,U,"fire-perf-compat"),(0,c.default)(i,j,"fire-rc"),(0,c.default)(i,F,"fire-rc-compat"),(0,c.default)(i,B,"fire-gcs"),(0,c.default)(i,V,"fire-gcs-compat"),(0,c.default)(i,z,"fire-fst"),(0,c.default)(i,$,"fire-fst-compat"),(0,c.default)(i,"fire-js","fire-js"),(0,c.default)(i,W,"fire-js-all"),i),K=new Map;
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t._apps=K;var J=new Map;function Y(e,t){try{e.container.addComponent(t)}catch(n){b.debug("Component ".concat(t.name," failed to register with FirebaseApp ").concat(e.name),n)}}function X(e,t){e.container.addOrOverwriteComponent(t)}function Z(e){var t=e.name;if(J.has(t))return b.debug("There were multiple attempts to register component ".concat(t,".")),!1;J.set(t,e);var n,r=(0,s.default)(K.values());try{for(r.s();!(n=r.n()).done;){var a=n.value;Y(a,e)}}catch(i){r.e(i)}finally{r.f()}return!0}function Q(e,t){var n=e.container.getProvider("heartbeat").getImmediate({optional:!0});return n&&n.triggerHeartbeat(),e.container.getProvider(t)}function ee(e,t){var n=arguments.length>2&&void 0!==arguments[2]?arguments[2]:G;Q(e,t).clearInstance(n)}function te(){J.clear()}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t._components=J;var ne=(o={},(0,c.default)(o,"no-app","No Firebase App '{$appName}' has been created - call Firebase App.initializeApp()"),(0,c.default)(o,"bad-app-name","Illegal App name: '{$appName}"),(0,c.default)(o,"duplicate-app","Firebase App named '{$appName}' already exists with different options or config"),(0,c.default)(o,"app-deleted","Firebase App named '{$appName}' already deleted"),(0,c.default)(o,"invalid-app-argument","firebase.{$appName}() takes either no argument or a Firebase App instance."),(0,c.default)(o,"invalid-log-argument","First argument to `onLog` must be null or a function."),(0,c.default)(o,"storage-open","Error thrown when opening storage. Original error: {$originalErrorMessage}."),(0,c.default)(o,"storage-get","Error thrown when reading from storage. Original error: {$originalErrorMessage}."),(0,c.default)(o,"storage-set","Error thrown when writing to storage. Original error: {$originalErrorMessage}."),(0,c.default)(o,"storage-delete","Error thrown when deleting from storage. Original error: {$originalErrorMessage}."),o),re=new p.ErrorFactory("app","Firebase",ne),ae=function(){function e(t,n,r){var a=this;(0,l.default)(this,e),this._isDeleted=!1,this._options=Object.assign({},t),this._config=Object.assign({},n),this._name=n.name,this._automaticDataCollectionEnabled=n.automaticDataCollectionEnabled,this._container=r,this.container.addComponent(new f.Component("app",(function(){return a}),"PUBLIC"))}return(0,d.default)(e,[{key:"checkDestroyed",value:function(){if(this.isDeleted)throw re.create("app-deleted",{appName:this._name})}},{key:"automaticDataCollectionEnabled",get:function(){return this.checkDestroyed(),this._automaticDataCollectionEnabled},set:function(e){this.checkDestroyed(),this._automaticDataCollectionEnabled=e}},{key:"name",get:function(){return this.checkDestroyed(),this._name}},{key:"options",get:function(){return this.checkDestroyed(),this._options}},{key:"config",get:function(){return this.checkDestroyed(),this._config}},{key:"container",get:function(){return this._container}},{key:"isDeleted",get:function(){return this._isDeleted},set:function(e){this._isDeleted=e}}]),e}(),ie=H;function oe(e){var t=arguments.length>1&&void 0!==arguments[1]?arguments[1]:{};if("object"!==typeof t){var n=t;t={name:n}}var r=Object.assign({name:G,automaticDataCollectionEnabled:!1},t),a=r.name;if("string"!==typeof a||!a)throw re.create("bad-app-name",{appName:String(a)});var i=K.get(a);if(i){if((0,p.deepEqual)(e,i.options)&&(0,p.deepEqual)(r,i.config))return i;throw re.create("duplicate-app",{appName:a})}var o,u=new f.ComponentContainer(a),c=(0,s.default)(J.values());try{for(c.s();!(o=c.n()).done;){var l=o.value;u.addComponent(l)}}catch(h){c.e(h)}finally{c.f()}var d=new ae(e,r,u);return K.set(a,d),d}function ue(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:G,t=K.get(e);if(!t)throw re.create("no-app",{appName:e});return t}function se(){return Array.from(K.values())}function ce(e){return le.apply(this,arguments)}function le(){return le=(0,u.default)(regeneratorRuntime.mark((function e(t){var n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(n=t.name,!K.has(n)){e.next=6;break}return K.delete(n),e.next=5,Promise.all(t.container.getProviders().map((function(e){return e.delete()})));case 5:t.isDeleted=!0;case 6:case"end":return e.stop()}}),e)}))),le.apply(this,arguments)}function de(e,t,n){var r,a=null!==(r=q[e])&&void 0!==r?r:e;n&&(a+="-".concat(n));var i=a.match(/\s|\//),o=t.match(/\s|\//);if(i||o){var u=['Unable to register library "'.concat(a,'" with version "').concat(t,'":')];return i&&u.push('library name "'.concat(a,'" contains illegal characters (whitespace or "/")')),i&&o&&u.push("and"),o&&u.push('version name "'.concat(t,'" contains illegal characters (whitespace or "/")')),void b.warn(u.join(" "))}Z(new f.Component("".concat(a,"-version"),(function(){return{library:a,version:t}}),"VERSION"))}function fe(e,t){if(null!==e&&"function"!==typeof e)throw re.create("invalid-log-argument");(0,h.setUserLogHandler)(e,t)}function he(e){(0,h.setLogLevel)(e)}
/**
 * @license
 * Copyright 2021 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.SDK_VERSION=ie;var pe="firebase-heartbeat-database",me=1,ve="firebase-heartbeat-store",ge=null;function _e(){return ge||(ge=(0,m.openDB)(pe,me,{upgrade:function(e,t){switch(t){case 0:e.createObjectStore(ve)}}}).catch((function(e){throw re.create("storage-open",{originalErrorMessage:e.message})}))),ge}function ye(e){return be.apply(this,arguments)}function be(){return be=(0,u.default)(regeneratorRuntime.mark((function e(t){var n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.prev=0,e.next=3,_e();case 3:return r=e.sent,e.abrupt("return",r.transaction(ve).objectStore(ve).get(Ie(t)));case 7:throw e.prev=7,e.t0=e["catch"](0),re.create("storage-get",{originalErrorMessage:null===(n=e.t0)||void 0===n?void 0:n.message});case 10:case"end":return e.stop()}}),e,null,[[0,7]])}))),be.apply(this,arguments)}function we(e,t){return ke.apply(this,arguments)}function ke(){return ke=(0,u.default)(regeneratorRuntime.mark((function e(t,n){var r,a,i,o;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.prev=0,e.next=3,_e();case 3:return a=e.sent,i=a.transaction(ve,"readwrite"),o=i.objectStore(ve),e.next=8,o.put(n,Ie(t));case 8:return e.abrupt("return",i.done);case 11:throw e.prev=11,e.t0=e["catch"](0),re.create("storage-set",{originalErrorMessage:null===(r=e.t0)||void 0===r?void 0:r.message});case 14:case"end":return e.stop()}}),e,null,[[0,11]])}))),ke.apply(this,arguments)}function Ie(e){return"".concat(e.name,"!").concat(e.options.appId)}
/**
 * @license
 * Copyright 2021 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var xe=1024,Re=2592e6,Ae=function(){function e(t){var n=this;(0,l.default)(this,e),this.container=t,this._heartbeatsCache=null;var r=this.container.getProvider("app").getImmediate();this._storage=new Se(r),this._heartbeatsCachePromise=this._storage.read().then((function(e){return n._heartbeatsCache=e,e}))}return(0,d.default)(e,[{key:"triggerHeartbeat",value:function(){var e=(0,u.default)(regeneratorRuntime.mark((function e(){var t,n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(t=this.container.getProvider("platform-logger").getImmediate(),n=t.getPlatformInfoString(),r=Ee(),null!==this._heartbeatsCache){e.next=7;break}return e.next=6,this._heartbeatsCachePromise;case 6:this._heartbeatsCache=e.sent;case 7:if(this._heartbeatsCache.lastSentHeartbeatDate!==r&&!this._heartbeatsCache.heartbeats.some((function(e){return e.date===r}))){e.next=11;break}return e.abrupt("return");case 11:this._heartbeatsCache.heartbeats.push({date:r,agent:n});case 12:return this._heartbeatsCache.heartbeats=this._heartbeatsCache.heartbeats.filter((function(e){var t=new Date(e.date).valueOf(),n=Date.now();return n-t<=Re})),e.abrupt("return",this._storage.overwrite(this._heartbeatsCache));case 14:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"getHeartbeatsHeader",value:function(){var e=(0,u.default)(regeneratorRuntime.mark((function e(){var t,n,r,a,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(null!==this._heartbeatsCache){e.next=3;break}return e.next=3,this._heartbeatsCachePromise;case 3:if(null!==this._heartbeatsCache&&0!==this._heartbeatsCache.heartbeats.length){e.next=5;break}return e.abrupt("return","");case 5:if(t=Ee(),n=Te(this._heartbeatsCache.heartbeats),r=n.heartbeatsToSend,a=n.unsentEntries,i=(0,p.base64urlEncodeWithoutPadding)(JSON.stringify({version:2,heartbeats:r})),this._heartbeatsCache.lastSentHeartbeatDate=t,!(a.length>0)){e.next=15;break}return this._heartbeatsCache.heartbeats=a,e.next=13,this._storage.overwrite(this._heartbeatsCache);case 13:e.next=17;break;case 15:this._heartbeatsCache.heartbeats=[],this._storage.overwrite(this._heartbeatsCache);case 17:return e.abrupt("return",i);case 18:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()}]),e}();function Ee(){var e=new Date;return e.toISOString().substring(0,10)}function Te(e){var t,n=arguments.length>1&&void 0!==arguments[1]?arguments[1]:xe,r=[],a=e.slice(),i=(0,s.default)(e);try{var o=function(){var e=t.value,i=r.find((function(t){return t.agent===e.agent}));if(i){if(i.dates.push(e.date),Oe(r)>n)return i.dates.pop(),"break"}else if(r.push({agent:e.agent,dates:[e.date]}),Oe(r)>n)return r.pop(),"break";a=a.slice(1)};for(i.s();!(t=i.n()).done;){var u=o();if("break"===u)break}}catch(c){i.e(c)}finally{i.f()}return{heartbeatsToSend:r,unsentEntries:a}}var Se=function(){function e(t){(0,l.default)(this,e),this.app=t,this._canUseIndexedDBPromise=this.runIndexedDBEnvironmentCheck()}return(0,d.default)(e,[{key:"runIndexedDBEnvironmentCheck",value:function(){var e=(0,u.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if((0,p.isIndexedDBAvailable)()){e.next=4;break}return e.abrupt("return",!1);case 4:return e.abrupt("return",(0,p.validateIndexedDBOpenable)().then((function(){return!0})).catch((function(){return!1})));case 5:case"end":return e.stop()}}),e)})));function t(){return e.apply(this,arguments)}return t}()},{key:"read",value:function(){var e=(0,u.default)(regeneratorRuntime.mark((function e(){var t,n;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this._canUseIndexedDBPromise;case 2:if(t=e.sent,t){e.next=7;break}return e.abrupt("return",{heartbeats:[]});case 7:return e.next=9,ye(this.app);case 9:return n=e.sent,e.abrupt("return",n||{heartbeats:[]});case 11:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"overwrite",value:function(){var e=(0,u.default)(regeneratorRuntime.mark((function e(t){var n,r,a;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this._canUseIndexedDBPromise;case 2:if(r=e.sent,r){e.next=7;break}return e.abrupt("return");case 7:return e.next=9,this.read();case 9:return a=e.sent,e.abrupt("return",we(this.app,{lastSentHeartbeatDate:null!==(n=t.lastSentHeartbeatDate)&&void 0!==n?n:a.lastSentHeartbeatDate,heartbeats:t.heartbeats}));case 11:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"add",value:function(){var e=(0,u.default)(regeneratorRuntime.mark((function e(t){var n,r,i;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this._canUseIndexedDBPromise;case 2:if(r=e.sent,r){e.next=7;break}return e.abrupt("return");case 7:return e.next=9,this.read();case 9:return i=e.sent,e.abrupt("return",we(this.app,{lastSentHeartbeatDate:null!==(n=t.lastSentHeartbeatDate)&&void 0!==n?n:i.lastSentHeartbeatDate,heartbeats:[].concat((0,a.default)(i.heartbeats),(0,a.default)(t.heartbeats))}));case 11:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()}]),e}();function Oe(e){return(0,p.base64urlEncodeWithoutPadding)(JSON.stringify({version:2,heartbeats:e})).length}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function Pe(e){Z(new f.Component("platform-logger",(function(e){return new v(e)}),"PRIVATE")),Z(new f.Component("heartbeat",(function(e){return new Ae(e)}),"PRIVATE")),de(_,y,e),de(_,y,"esm2017"),de("fire-js","")}Pe("")},"4d90":function(e,t,n){"use strict";var r=n("23e7"),a=n("0ccb").start,i=n("9a0c");r({target:"String",proto:!0,forced:i},{padStart:function(e){return a(this,e,arguments.length>1?arguments[1]:void 0)}})},"4ec9":function(e,t,n){"use strict";var r=n("6d61"),a=n("6566");e.exports=r("Map",(function(e){return function(){return e(this,arguments.length?arguments[0]:void 0)}}),a)},"4f96":function(e,t,n){"use strict";Object.defineProperty(t,"__esModule",{value:!0}),t.default=s;var r=u(n("0d21")),a=u(n("db90")),i=u(n("06c5")),o=u(n("3d8c"));function u(e){return e&&e.__esModule?e:{default:e}}function s(e){return(0,r.default)(e)||(0,a.default)(e)||(0,i.default)(e)||(0,o.default)()}},"4fad":function(e,t,n){var r=n("23e7"),a=n("6f53").entries;r({target:"Object",stat:!0},{entries:function(e){return a(e)}})},"51cf":function(e,t,n){"use strict";(function(e){var t=n("dbce"),r=n("4ea4");n("caad"),n("f4b3"),n("d3b7"),n("07ac"),n("ac1f"),n("2532"),n("3ca3"),n("466d"),n("2ca0"),n("10d1"),n("ddb0"),n("bf19"),n("96cf");var a=r(n("d4ec")),i=r(n("bee2")),o=r(n("1da1")),u=r(n("ef55")),s=t(n("2a53")),c=n("ebd1"),l=n("0ab9"),d="@firebase/auth-compat",f="0.2.18",h=1e3;function p(){var e;return(null===(e=null===self||void 0===self?void 0:self.location)||void 0===e?void 0:e.protocol)||null}function m(){return"http:"===p()||"https:"===p()}function v(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,l.getUA)();return!("file:"!==p()&&"ionic:"!==p()&&"capacitor:"!==p()||!e.toLowerCase().match(/iphone|ipad|ipod|android/))}function g(){return(0,l.isReactNative)()||(0,l.isNode)()}function _(){return(0,l.isIE)()&&11===(null===document||void 0===document?void 0:document.documentMode)}function y(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,l.getUA)();return/Edge\/\d+/.test(e)}function b(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:(0,l.getUA)();return _()||y(e)}function w(){try{var e=self.localStorage,t=s._generateEventId();if(e)return e["setItem"](t,"1"),e["removeItem"](t),!b()||(0,l.isIndexedDBAvailable)()}catch(n){return k()&&(0,l.isIndexedDBAvailable)()}return!1}function k(){return"undefined"!==typeof e&&"WorkerGlobalScope"in e&&"importScripts"in e}function I(){return(m()||(0,l.isBrowserExtension)()||v())&&!g()&&w()&&!k()}function x(){return v()&&"undefined"!==typeof document}function R(){return A.apply(this,arguments)}function A(){return A=(0,o.default)(regeneratorRuntime.mark((function e(){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(x()){e.next=2;break}return e.abrupt("return",!1);case 2:return e.abrupt("return",new Promise((function(e){var t=setTimeout((function(){e(!1)}),h);document.addEventListener("deviceready",(function(){clearTimeout(t),e(!0)}))})));case 3:case"end":return e.stop()}}),e)}))),A.apply(this,arguments)}function E(){return"undefined"!==typeof window?window:null}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var T={LOCAL:"local",NONE:"none",SESSION:"session"},S=s._assert,O="persistence";function P(e,t){S(Object.values(T).includes(t),e,"invalid-persistence-type"),(0,l.isReactNative)()?S(t!==T.SESSION,e,"unsupported-persistence-type"):(0,l.isNode)()?S(t===T.NONE,e,"unsupported-persistence-type"):k()?S(t===T.NONE||t===T.LOCAL&&(0,l.isIndexedDBAvailable)(),e,"unsupported-persistence-type"):S(t===T.NONE||w(),e,"unsupported-persistence-type")}function C(e){return N.apply(this,arguments)}function N(){return N=(0,o.default)(regeneratorRuntime.mark((function e(t){var n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,t._initializationPromise;case 2:n=M(),r=s._persistenceKeyName(O,t.config.apiKey,t.name),n&&n.setItem(r,t._getPersistence());case 5:case"end":return e.stop()}}),e)}))),N.apply(this,arguments)}function D(e,t){var n=M();if(!n)return[];var r=s._persistenceKeyName(O,e,t),a=n.getItem(r);switch(a){case T.NONE:return[s.inMemoryPersistence];case T.LOCAL:return[s.indexedDBLocalPersistence,s.browserSessionPersistence];case T.SESSION:return[s.browserSessionPersistence];default:return[]}}function M(){var e;try{return(null===(e=E())||void 0===e?void 0:e.sessionStorage)||null}catch(t){return null}}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */var L=s._assert,U=function(){function e(){(0,a.default)(this,e),this.browserResolver=s._getInstance(s.browserPopupRedirectResolver),this.cordovaResolver=s._getInstance(s.cordovaPopupRedirectResolver),this.underlyingResolver=null,this._redirectPersistence=s.browserSessionPersistence,this._completeRedirectFn=s._getRedirectResult,this._overrideRedirectResult=s._overrideRedirectResult}return(0,i.default)(e,[{key:"_initialize",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.selectUnderlyingResolver();case 2:return e.abrupt("return",this.assertedUnderlyingResolver._initialize(t));case 3:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"_openPopup",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t,n,r,a){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.selectUnderlyingResolver();case 2:return e.abrupt("return",this.assertedUnderlyingResolver._openPopup(t,n,r,a));case 3:case"end":return e.stop()}}),e,this)})));function t(t,n,r,a){return e.apply(this,arguments)}return t}()},{key:"_openRedirect",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t,n,r,a){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,this.selectUnderlyingResolver();case 2:return e.abrupt("return",this.assertedUnderlyingResolver._openRedirect(t,n,r,a));case 3:case"end":return e.stop()}}),e,this)})));function t(t,n,r,a){return e.apply(this,arguments)}return t}()},{key:"_isIframeWebStorageSupported",value:function(e,t){this.assertedUnderlyingResolver._isIframeWebStorageSupported(e,t)}},{key:"_originValidation",value:function(e){return this.assertedUnderlyingResolver._originValidation(e)}},{key:"selectUnderlyingResolver",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:if(!this.underlyingResolver){e.next=2;break}return e.abrupt("return");case 2:return e.next=4,R();case 4:t=e.sent,this.underlyingResolver=t?this.cordovaResolver:this.browserResolver;case 6:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"_shouldInitProactively",get:function(){return x()||this.browserResolver._shouldInitProactively}},{key:"assertedUnderlyingResolver",get:function(){return L(this.underlyingResolver,"internal-error"),this.underlyingResolver}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function j(e){return e.unwrap()}function F(e){return e.wrapped()}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function B(e){return z(e)}function V(e,t){var n,r,a=null===(n=t.customData)||void 0===n?void 0:n._tokenResponse;if("auth/multi-factor-auth-required"===(null===(r=t)||void 0===r?void 0:r.code)){var i=t;i.resolver=new G(e,s.getMultiFactorResolver(e,t))}else if(a){var o=z(t),u=t;o&&(u.credential=o,u.tenantId=a.tenantId||void 0,u.email=a.email||void 0,u.phoneNumber=a.phoneNumber||void 0)}}function z(e){var t=e instanceof l.FirebaseError?e.customData:e,n=t._tokenResponse;if(!n)return null;if(!(e instanceof l.FirebaseError)&&"temporaryProof"in n&&"phoneNumber"in n)return s.PhoneAuthProvider.credentialFromResult(e);var r,a=n.providerId;if(!a||a===s.ProviderId.PASSWORD)return null;switch(a){case s.ProviderId.GOOGLE:r=s.GoogleAuthProvider;break;case s.ProviderId.FACEBOOK:r=s.FacebookAuthProvider;break;case s.ProviderId.GITHUB:r=s.GithubAuthProvider;break;case s.ProviderId.TWITTER:r=s.TwitterAuthProvider;break;default:var i=n.oauthIdToken,o=n.oauthAccessToken,u=n.oauthTokenSecret,c=n.pendingToken,d=n.nonce;return o||u||i||c?c?a.startsWith("saml.")?s.SAMLAuthCredential._create(a,c):s.OAuthCredential._fromParams({providerId:a,signInMethod:a,pendingToken:c,idToken:i,accessToken:o}):new s.OAuthProvider(a).credential({idToken:i,accessToken:o,rawNonce:d}):null}return e instanceof l.FirebaseError?r.credentialFromError(e):r.credentialFromResult(e)}function $(e,t){return t.catch((function(t){throw t instanceof l.FirebaseError&&V(e,t),t})).then((function(e){var t=e.operationType,n=e.user;return{operationType:t,credential:B(e),additionalUserInfo:s.getAdditionalUserInfo(e),user:q.getOrCreate(n)}}))}function W(e,t){return H.apply(this,arguments)}function H(){return H=(0,o.default)(regeneratorRuntime.mark((function e(t,n){var r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,n;case 2:return r=e.sent,e.abrupt("return",{verificationId:r.verificationId,confirm:function(e){return $(t,r.confirm(e))}});case 4:case"end":return e.stop()}}),e)}))),H.apply(this,arguments)}var G=function(){function e(t,n){(0,a.default)(this,e),this.resolver=n,this.auth=F(t)}return(0,i.default)(e,[{key:"resolveSignIn",value:function(e){return $(j(this.auth),this.resolver.resolveSignIn(e))}},{key:"session",get:function(){return this.resolver.session}},{key:"hints",get:function(){return this.resolver.hints}}]),e}(),q=function(){function e(t){(0,a.default)(this,e),this._delegate=t,this.multiFactor=s.multiFactor(t)}return(0,i.default)(e,[{key:"delete",value:function(){return this._delegate.delete()}},{key:"reload",value:function(){return this._delegate.reload()}},{key:"toJSON",value:function(){return this._delegate.toJSON()}},{key:"getIdTokenResult",value:function(e){return this._delegate.getIdTokenResult(e)}},{key:"getIdToken",value:function(e){return this._delegate.getIdToken(e)}},{key:"linkAndRetrieveDataWithCredential",value:function(e){return this.linkWithCredential(e)}},{key:"linkWithCredential",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",$(this.auth,s.linkWithCredential(this._delegate,t)));case 1:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"linkWithPhoneNumber",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",W(this.auth,s.linkWithPhoneNumber(this._delegate,t,n)));case 1:case"end":return e.stop()}}),e,this)})));function t(t,n){return e.apply(this,arguments)}return t}()},{key:"linkWithPopup",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",$(this.auth,s.linkWithPopup(this._delegate,t,U)));case 1:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"linkWithRedirect",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,C(s._castAuth(this.auth));case 2:return e.abrupt("return",s.linkWithRedirect(this._delegate,t,U));case 3:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"reauthenticateAndRetrieveDataWithCredential",value:function(e){return this.reauthenticateWithCredential(e)}},{key:"reauthenticateWithCredential",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",$(this.auth,s.reauthenticateWithCredential(this._delegate,t)));case 1:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"reauthenticateWithPhoneNumber",value:function(e,t){return W(this.auth,s.reauthenticateWithPhoneNumber(this._delegate,e,t))}},{key:"reauthenticateWithPopup",value:function(e){return $(this.auth,s.reauthenticateWithPopup(this._delegate,e,U))}},{key:"reauthenticateWithRedirect",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,C(s._castAuth(this.auth));case 2:return e.abrupt("return",s.reauthenticateWithRedirect(this._delegate,t,U));case 3:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"sendEmailVerification",value:function(e){return s.sendEmailVerification(this._delegate,e)}},{key:"unlink",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.next=2,s.unlink(this._delegate,t);case 2:return e.abrupt("return",this);case 3:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"updateEmail",value:function(e){return s.updateEmail(this._delegate,e)}},{key:"updatePassword",value:function(e){return s.updatePassword(this._delegate,e)}},{key:"updatePhoneNumber",value:function(e){return s.updatePhoneNumber(this._delegate,e)}},{key:"updateProfile",value:function(e){return s.updateProfile(this._delegate,e)}},{key:"verifyBeforeUpdateEmail",value:function(e,t){return s.verifyBeforeUpdateEmail(this._delegate,e,t)}},{key:"emailVerified",get:function(){return this._delegate.emailVerified}},{key:"isAnonymous",get:function(){return this._delegate.isAnonymous}},{key:"metadata",get:function(){return this._delegate.metadata}},{key:"phoneNumber",get:function(){return this._delegate.phoneNumber}},{key:"providerData",get:function(){return this._delegate.providerData}},{key:"refreshToken",get:function(){return this._delegate.refreshToken}},{key:"tenantId",get:function(){return this._delegate.tenantId}},{key:"displayName",get:function(){return this._delegate.displayName}},{key:"email",get:function(){return this._delegate.email}},{key:"photoURL",get:function(){return this._delegate.photoURL}},{key:"providerId",get:function(){return this._delegate.providerId}},{key:"uid",get:function(){return this._delegate.uid}},{key:"auth",get:function(){return this._delegate.auth}}],[{key:"getOrCreate",value:function(t){return e.USER_MAP.has(t)||e.USER_MAP.set(t,new e(t)),e.USER_MAP.get(t)}}]),e}();
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */q.USER_MAP=new WeakMap;
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
var K=s._assert,J=function(){function e(t,n){if((0,a.default)(this,e),this.app=t,n.isInitialized())return this._delegate=n.getImmediate(),void this.linkUnderlyingAuth();var r=t.options.apiKey;K(r,"invalid-api-key",{appName:t.name}),K(r,"invalid-api-key",{appName:t.name});var i="undefined"!==typeof window?U:void 0;this._delegate=n.initialize({options:{persistence:X(r,t.name),popupRedirectResolver:i}}),this._delegate._updateErrorMap(s.debugErrorMap),this.linkUnderlyingAuth()}return(0,i.default)(e,[{key:"useDeviceLanguage",value:function(){this._delegate.useDeviceLanguage()}},{key:"signOut",value:function(){return this._delegate.signOut()}},{key:"useEmulator",value:function(e,t){s.connectAuthEmulator(this._delegate,e,t)}},{key:"applyActionCode",value:function(e){return s.applyActionCode(this._delegate,e)}},{key:"checkActionCode",value:function(e){return s.checkActionCode(this._delegate,e)}},{key:"confirmPasswordReset",value:function(e,t){return s.confirmPasswordReset(this._delegate,e,t)}},{key:"createUserWithEmailAndPassword",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t,n){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return e.abrupt("return",$(this._delegate,s.createUserWithEmailAndPassword(this._delegate,t,n)));case 1:case"end":return e.stop()}}),e,this)})));function t(t,n){return e.apply(this,arguments)}return t}()},{key:"fetchProvidersForEmail",value:function(e){return this.fetchSignInMethodsForEmail(e)}},{key:"fetchSignInMethodsForEmail",value:function(e){return s.fetchSignInMethodsForEmail(this._delegate,e)}},{key:"isSignInWithEmailLink",value:function(e){return s.isSignInWithEmailLink(this._delegate,e)}},{key:"getRedirectResult",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return K(I(),this._delegate,"operation-not-supported-in-this-environment"),e.next=3,s.getRedirectResult(this._delegate,U);case 3:if(t=e.sent,t){e.next=6;break}return e.abrupt("return",{credential:null,user:null});case 6:return e.abrupt("return",$(this._delegate,Promise.resolve(t)));case 7:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"addFrameworkForLogging",value:function(e){s.addFrameworkForLogging(this._delegate,e)}},{key:"onAuthStateChanged",value:function(e,t,n){var r=Y(e,t,n),a=r.next,i=r.error,o=r.complete;return this._delegate.onAuthStateChanged(a,i,o)}},{key:"onIdTokenChanged",value:function(e,t,n){var r=Y(e,t,n),a=r.next,i=r.error,o=r.complete;return this._delegate.onIdTokenChanged(a,i,o)}},{key:"sendSignInLinkToEmail",value:function(e,t){return s.sendSignInLinkToEmail(this._delegate,e,t)}},{key:"sendPasswordResetEmail",value:function(e,t){return s.sendPasswordResetEmail(this._delegate,e,t||void 0)}},{key:"setPersistence",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t){var n,r;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:P(this._delegate,t),e.t0=t,e.next=e.t0===T.SESSION?4:e.t0===T.LOCAL?6:e.t0===T.NONE?11:13;break;case 4:return n=s.browserSessionPersistence,e.abrupt("break",14);case 6:return e.next=8,s._getInstance(s.indexedDBLocalPersistence)._isAvailable();case 8:return r=e.sent,n=r?s.indexedDBLocalPersistence:s.browserLocalPersistence,e.abrupt("break",14);case 11:return n=s.inMemoryPersistence,e.abrupt("break",14);case 13:return e.abrupt("return",s._fail("argument-error",{appName:this._delegate.name}));case 14:return e.abrupt("return",this._delegate.setPersistence(n));case 15:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"signInAndRetrieveDataWithCredential",value:function(e){return this.signInWithCredential(e)}},{key:"signInAnonymously",value:function(){return $(this._delegate,s.signInAnonymously(this._delegate))}},{key:"signInWithCredential",value:function(e){return $(this._delegate,s.signInWithCredential(this._delegate,e))}},{key:"signInWithCustomToken",value:function(e){return $(this._delegate,s.signInWithCustomToken(this._delegate,e))}},{key:"signInWithEmailAndPassword",value:function(e,t){return $(this._delegate,s.signInWithEmailAndPassword(this._delegate,e,t))}},{key:"signInWithEmailLink",value:function(e,t){return $(this._delegate,s.signInWithEmailLink(this._delegate,e,t))}},{key:"signInWithPhoneNumber",value:function(e,t){return W(this._delegate,s.signInWithPhoneNumber(this._delegate,e,t))}},{key:"signInWithPopup",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return K(I(),this._delegate,"operation-not-supported-in-this-environment"),e.abrupt("return",$(this._delegate,s.signInWithPopup(this._delegate,t,U)));case 2:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"signInWithRedirect",value:function(){var e=(0,o.default)(regeneratorRuntime.mark((function e(t){return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return K(I(),this._delegate,"operation-not-supported-in-this-environment"),e.next=3,C(this._delegate);case 3:return e.abrupt("return",s.signInWithRedirect(this._delegate,t,U));case 4:case"end":return e.stop()}}),e,this)})));function t(t){return e.apply(this,arguments)}return t}()},{key:"updateCurrentUser",value:function(e){return this._delegate.updateCurrentUser(e)}},{key:"verifyPasswordResetCode",value:function(e){return s.verifyPasswordResetCode(this._delegate,e)}},{key:"unwrap",value:function(){return this._delegate}},{key:"_delete",value:function(){return this._delegate._delete()}},{key:"linkUnderlyingAuth",value:function(){var e=this;this._delegate.wrapped=function(){return e}}},{key:"emulatorConfig",get:function(){return this._delegate.emulatorConfig}},{key:"currentUser",get:function(){return this._delegate.currentUser?q.getOrCreate(this._delegate.currentUser):null}},{key:"languageCode",get:function(){return this._delegate.languageCode},set:function(e){this._delegate.languageCode=e}},{key:"settings",get:function(){return this._delegate.settings}},{key:"tenantId",get:function(){return this._delegate.tenantId},set:function(e){this._delegate.tenantId=e}}]),e}();function Y(e,t,n){var r=e;"function"!==typeof e&&(r=e.next,t=e.error,n=e.complete);var a=r,i=function(e){return a(e&&q.getOrCreate(e))};return{next:i,error:t,complete:n}}function X(e,t){var n=D(e,t);if("undefined"===typeof self||n.includes(s.indexedDBLocalPersistence)||n.push(s.indexedDBLocalPersistence),"undefined"!==typeof window)for(var r=0,a=[s.browserLocalPersistence,s.browserSessionPersistence];r<a.length;r++){var i=a[r];n.includes(i)||n.push(i)}return n.includes(s.inMemoryPersistence)||n.push(s.inMemoryPersistence),n}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */J.Persistence=T;var Z=function(){function e(){(0,a.default)(this,e),this.providerId="phone",this._delegate=new s.PhoneAuthProvider(j(u.default.auth()))}return(0,i.default)(e,[{key:"verifyPhoneNumber",value:function(e,t){return this._delegate.verifyPhoneNumber(e,t)}},{key:"unwrap",value:function(){return this._delegate}}],[{key:"credential",value:function(e,t){return s.PhoneAuthProvider.credential(e,t)}}]),e}();Z.PHONE_SIGN_IN_METHOD=s.PhoneAuthProvider.PHONE_SIGN_IN_METHOD,Z.PROVIDER_ID=s.PhoneAuthProvider.PROVIDER_ID;
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
var Q=s._assert,ee=function(){function e(t,n){var r,i=arguments.length>2&&void 0!==arguments[2]?arguments[2]:u.default.app();(0,a.default)(this,e),Q(null===(r=i.options)||void 0===r?void 0:r.apiKey,"invalid-api-key",{appName:i.name}),this._delegate=new s.RecaptchaVerifier(t,n,i.auth()),this.type=this._delegate.type}return(0,i.default)(e,[{key:"clear",value:function(){this._delegate.clear()}},{key:"render",value:function(){return this._delegate.render()}},{key:"verify",value:function(){return this._delegate.verify()}}]),e}(),te="auth-compat";function ne(e){e.INTERNAL.registerComponent(new c.Component(te,(function(e){var t=e.getProvider("app-compat").getImmediate(),n=e.getProvider("auth");return new J(t,n)}),"PUBLIC").setServiceProps({ActionCodeInfo:{Operation:{EMAIL_SIGNIN:s.ActionCodeOperation.EMAIL_SIGNIN,PASSWORD_RESET:s.ActionCodeOperation.PASSWORD_RESET,RECOVER_EMAIL:s.ActionCodeOperation.RECOVER_EMAIL,REVERT_SECOND_FACTOR_ADDITION:s.ActionCodeOperation.REVERT_SECOND_FACTOR_ADDITION,VERIFY_AND_CHANGE_EMAIL:s.ActionCodeOperation.VERIFY_AND_CHANGE_EMAIL,VERIFY_EMAIL:s.ActionCodeOperation.VERIFY_EMAIL}},EmailAuthProvider:s.EmailAuthProvider,FacebookAuthProvider:s.FacebookAuthProvider,GithubAuthProvider:s.GithubAuthProvider,GoogleAuthProvider:s.GoogleAuthProvider,OAuthProvider:s.OAuthProvider,SAMLAuthProvider:s.SAMLAuthProvider,PhoneAuthProvider:Z,PhoneMultiFactorGenerator:s.PhoneMultiFactorGenerator,RecaptchaVerifier:ee,TwitterAuthProvider:s.TwitterAuthProvider,Auth:J,AuthCredential:s.AuthCredential,Error:l.FirebaseError}).setInstantiationMode("LAZY").setMultipleInstances(!1)),e.registerVersion(d,f)}ne(u.default)}).call(this,n("c8ba"))},"53ca":function(e,t,n){"use strict";function r(e){return"function"===typeof Symbol&&"symbol"===typeof Symbol.iterator?t.default=r=function(e){return typeof e}:t.default=r=function(e){return e&&"function"===typeof Symbol&&e.constructor===Symbol&&e!==Symbol.prototype?"symbol":typeof e},r(e)}n("a4d3"),n("e01a"),n("d28b"),n("d3b7"),n("3ca3"),n("ddb0"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=r},"55b8":function(e,t,n){"use strict";var r=n("4ea4");Object.defineProperty(t,"__esModule",{value:!0}),Object.defineProperty(t,"default",{enumerable:!0,get:function(){return a.default}});var a=r(n("ef55")),i="firebase",o="9.9.0";
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
a.default.registerVersion(i,o,"app-compat")},"5d34":function(e,t,n){"use strict";Object.defineProperty(t,"__esModule",{value:!0}),t.default=i;var r=a(n("7e84"));function a(e){return e&&e.__esModule?e:{default:e}}function i(e,t){while(!Object.prototype.hasOwnProperty.call(e,t))if(e=(0,r.default)(e),null===e)break;return e}},6005:function(e,t,n){"use strict";Object.defineProperty(t,"__esModule",{value:!0}),t.default=i;var r=a(n("6b75"));function a(e){return e&&e.__esModule?e:{default:e}}function i(e){if(Array.isArray(e))return(0,r.default)(e)}},6062:function(e,t,n){"use strict";var r=n("6d61"),a=n("6566");e.exports=r("Set",(function(e){return function(){return e(this,arguments.length?arguments[0]:void 0)}}),a)},6566:function(e,t,n){"use strict";var r=n("9bf2").f,a=n("7c73"),i=n("e2cc"),o=n("0366"),u=n("19aa"),s=n("2266"),c=n("7dd0"),l=n("2626"),d=n("83ab"),f=n("f183").fastKey,h=n("69f3"),p=h.set,m=h.getterFor;e.exports={getConstructor:function(e,t,n,c){var l=e((function(e,r){u(e,l,t),p(e,{type:t,index:a(null),first:void 0,last:void 0,size:0}),d||(e.size=0),void 0!=r&&s(r,e[c],e,n)})),h=m(t),v=function(e,t,n){var r,a,i=h(e),o=g(e,t);return o?o.value=n:(i.last=o={index:a=f(t,!0),key:t,value:n,previous:r=i.last,next:void 0,removed:!1},i.first||(i.first=o),r&&(r.next=o),d?i.size++:e.size++,"F"!==a&&(i.index[a]=o)),e},g=function(e,t){var n,r=h(e),a=f(t);if("F"!==a)return r.index[a];for(n=r.first;n;n=n.next)if(n.key==t)return n};return i(l.prototype,{clear:function(){var e=this,t=h(e),n=t.index,r=t.first;while(r)r.removed=!0,r.previous&&(r.previous=r.previous.next=void 0),delete n[r.index],r=r.next;t.first=t.last=void 0,d?t.size=0:e.size=0},delete:function(e){var t=this,n=h(t),r=g(t,e);if(r){var a=r.next,i=r.previous;delete n.index[r.index],r.removed=!0,i&&(i.next=a),a&&(a.previous=i),n.first==r&&(n.first=a),n.last==r&&(n.last=i),d?n.size--:t.size--}return!!r},forEach:function(e){var t,n=h(this),r=o(e,arguments.length>1?arguments[1]:void 0,3);while(t=t?t.next:n.first){r(t.value,t.key,this);while(t&&t.removed)t=t.previous}},has:function(e){return!!g(this,e)}}),i(l.prototype,n?{get:function(e){var t=g(this,e);return t&&t.value},set:function(e,t){return v(this,0===e?0:e,t)}}:{add:function(e){return v(this,e=0===e?0:e,e)}}),d&&r(l.prototype,"size",{get:function(){return h(this).size}}),l},setStrong:function(e,t,n){var r=t+" Iterator",a=m(t),i=m(r);c(e,t,(function(e,t){p(this,{type:r,target:e,state:a(e),kind:t,last:void 0})}),(function(){var e=i(this),t=e.kind,n=e.last;while(n&&n.removed)n=n.previous;return e.target&&(e.last=n=n?n.next:e.state.first)?"keys"==t?{value:n.key,done:!1}:"values"==t?{value:n.value,done:!1}:{value:[n.key,n.value],done:!1}:(e.target=void 0,{value:void 0,done:!0})}),n?"entries":"values",!n,!0),l(t)}}},"6b02":function(module,exports,__webpack_require__){"use strict";var _interopRequireDefault=__webpack_require__("4ea4");__webpack_require__("99af"),__webpack_require__("caad"),__webpack_require__("c975"),__webpack_require__("acd8"),__webpack_require__("ac1f"),__webpack_require__("2532"),__webpack_require__("466d"),__webpack_require__("5319"),__webpack_require__("1276"),Object.defineProperty(exports,"__esModule",{value:!0}),exports.default=void 0;var _createForOfIteratorHelper2=_interopRequireDefault(__webpack_require__("b85c")),rpx=uni.getSystemInfoSync().screenWidth/750,cfg=__webpack_require__("96d0"),_default={name:"parser",data:function(){return{uid:this._uid,scaleAm:"",showAm:"",imgs:[],nodes:[]}},props:{html:null,autopause:{type:Boolean,default:!0},autosetTitle:{type:Boolean,default:!0},domain:String,gestureZoom:Boolean,lazyLoad:Boolean,selectable:Boolean,tagStyle:Object,showWithAnimation:Boolean,useAnchor:Boolean},watch:{html:function(e){this.setContent(e)}},mounted:function(){this.imgList=[],this.imgList.each=function(e){for(var t=0,n=this.length;t<n;t++)this.setItem(t,e(this[t],t,this))},this.imgList.setItem=function(e,t){if(void 0!=e&&t){if(0==t.indexOf("http")&&this.includes(t)){for(var n,r="",a=0;n=t[a];a++){if("/"==n&&"/"!=t[a-1]&&"/"!=t[a+1])break;r+=Math.random()>.5?n.toUpperCase():n}return r+=t.substr(a),this[e]=r}if(this[e]=t,t.includes("data:image")){var i=t.match(/data:image\/(\S+?);(\S+?),(.+)/);if(!i)return}}},this.html&&this.setContent(this.html)},beforeDestroy:function(){this._observer&&this._observer.disconnect(),this.imgList.each((function(e){})),clearInterval(this._timer)},methods:{_Dom2Str:function(e){var t,n="",r=(0,_createForOfIteratorHelper2.default)(e);try{for(r.s();!(t=r.n()).done;){var a=t.value;if("text"==a.type)n+=a.text;else{for(var i in n+="<"+a.name,a.attrs||{})n+=" "+i+'="'+a.attrs[i]+'"';a.children&&a.children.length?n+=">"+this._Dom2Str(a.children)+"</"+a.name+">":n+=">"}}}catch(o){r.e(o)}finally{r.f()}return n},_handleHtml:function(e,t){if("string"!=typeof e&&(e=this._Dom2Str(e.nodes||e)),e.includes("rpx")&&(e=e.replace(/[0-9.]+\s*rpx/g,(function(e){return parseFloat(e)*rpx+"px"}))),!t){var n="<style scoped>@keyframes show{0%{opacity:0}100%{opacity:1}}";for(var r in cfg.userAgentStyles)n+="".concat(r,"{").concat(cfg.userAgentStyles[r],"}");for(r in this.tagStyle)n+="".concat(r,"{").concat(this.tagStyle[r],"}");n+="</style>",e=n+e}return e},setContent:function(e,t){var n=this;if(e){var r=document.createElement("div");t?this.rtf?this.rtf.appendChild(r):this.rtf=r:(this.rtf&&this.rtf.parentNode.removeChild(this.rtf),this.rtf=r),r.innerHTML=this._handleHtml(e,t);for(var a,i=this.rtf.getElementsByTagName("style"),o=0;a=i[o++];)a.innerHTML=a.innerHTML.replace(/body/g,"#rtf"+this._uid),a.setAttribute("scoped","true");!this._observer&&this.lazyLoad&&IntersectionObserver&&(this._observer=new IntersectionObserver((function(e){for(var t,r=0;t=e[r++];)t.isIntersecting&&(t.target.src=t.target.getAttribute("data-src"),t.target.removeAttribute("data-src"),n._observer.unobserve(t.target))}),{rootMargin:"900px 0px 900px 0px"}));var u=this,s=this.rtf.getElementsByTagName("title");s.length&&this.autosetTitle&&uni.setNavigationBarTitle({title:s[0].innerText}),this.imgList.length=0;for(var c,l=this.rtf.getElementsByTagName("img"),d=0,f=0;c=l[d];d++){c.style.maxWidth="100%";var h=c.getAttribute("src");this.domain&&h&&("/"==h[0]?"/"==h[1]?c.src=(this.domain.includes("://")?this.domain.split("://")[0]:"")+":"+h:c.src=this.domain+h:h.includes("://")||(c.src=this.domain+"/"+h)),c.hasAttribute("ignore")||"A"==c.parentElement.nodeName||(c.i=f++,u.imgList.push(c.src||c.getAttribute("data-src")),c.onclick=function(){var e=!0;this.ignore=function(){return e=!1},u.$emit("imgtap",this),e&&uni.previewImage({current:this.i,urls:u.imgList})}),c.onerror=function(){u.$emit("error",{source:"img",target:this})},u.lazyLoad&&this._observer&&c.src&&0!=c.i&&(c.setAttribute("data-src",c.src),c.removeAttribute("src"),this._observer.observe(c))}var p,m=this.rtf.getElementsByTagName("a"),v=(0,_createForOfIteratorHelper2.default)(m);try{for(v.s();!(p=v.n()).done;){var g=p.value;g.onclick=function(){var e=!0,t=this.getAttribute("href");if(u.$emit("linkpress",{href:t,ignore:function(){return e=!1}}),e&&t)if("#"==t[0])u.useAnchor&&u.navigateTo({id:t.substr(1)});else{if(0==t.indexOf("http")||0==t.indexOf("//"))return!0;uni.navigateTo({url:t})}return!1}}}catch(A){v.e(A)}finally{v.f()}var _=this.rtf.getElementsByTagName("video");u.videoContexts=_;for(var y,b=0;y=_[b++];)y.style.width="100%",y.onerror=function(){u.$emit("error",{source:"video",target:this})},y.onplay=function(){if(u.autopause)for(var e,t=0;e=u.videoContexts[t++];)e!=this&&e.pause()};var w,k,I=this.rtf.getElementsByTagName("audios"),x=(0,_createForOfIteratorHelper2.default)(I);try{for(x.s();!(w=x.n()).done;){var R=w.value;R.onerror=function(){u.$emit("error",{source:"audio",target:this})}}}catch(A){x.e(A)}finally{x.f()}this.document=this.rtf,t||document.getElementById("rtf"+this._uid).appendChild(this.rtf),this.$nextTick((function(){n.nodes=[1],n.$emit("load")})),setTimeout((function(){return n.showAm=""}),500),clearInterval(this._timer),this._timer=setInterval((function(){var e=[n.rtf.getBoundingClientRect()];n.width=e[0].width,e[0].height==k&&(n.$emit("ready",e[0]),clearInterval(n._timer)),k=e[0].height}),350),this.showWithAnimation&&!t&&(this.showAm="animation:show .5s")}else this.rtf&&!t&&this.rtf.parentNode.removeChild(this.rtf)},getText:function(){arguments.length>0&&void 0!==arguments[0]||this.nodes;return this.rtf.innerText},navigateTo:function(e){if(!this.useAnchor)return e.fail&&e.fail({errMsg:"Anchor is disabled"});if(!e.id)return window.scrollTo(0,this.rtf.offsetTop),e.success&&e.success({errMsg:"pageScrollTo:ok"});var t=document.getElementById(e.id);if(!t)return e.fail&&e.fail({errMsg:"Label not found"});e.scrollTop=this.rtf.offsetTop+t.offsetTop,uni.pageScrollTo(e)},getVideoContext:function(e){if(!e)return this.videoContexts;for(var t=this.videoContexts.length;t--;)if(this.videoContexts[t].id==e)return this.videoContexts[t]},preLoad:function preLoad(html,num){html.constructor==Array&&(html=this._Dom2Str(html));var script="var contain=document.createElement('div');contain.innerHTML='"+html.replace(/'/g,"\\'")+"';for(var imgs=contain.querySelectorAll('img'),i=imgs.length-1;i>="+num+";i--)imgs[i].removeAttribute('src');";eval(script)},_tap:function(e){if(this.gestureZoom&&e.timeStamp-this._lastT<300){var t=e.touches[0].pageY-e.currentTarget.offsetTop;if(this._zoom)this._scaleAm.translateX(0).scale(1).step(),uni.pageScrollTo({scrollTop:(t+this._initY)/2-e.touches[0].clientY,duration:400});else{var n=e.touches[0].pageX-e.currentTarget.offsetLeft;this._initY=t,this._scaleAm=uni.createAnimation({transformOrigin:"".concat(n,"px ").concat(this._initY,"px 0"),timingFunction:"ease-in-out"}),this._scaleAm.scale(2).step(),this._tMax=n/2,this._tMin=(n-this.width)/2,this._tX=0}this._zoom=!this._zoom,this.scaleAm=this._scaleAm.export()}this._lastT=e.timeStamp},_touchstart:function(e){1==e.touches.length&&(this._initX=this._lastX=e.touches[0].pageX)},_touchmove:function(e){var t=e.touches[0].pageX-this._lastX;if(this._zoom&&1==e.touches.length&&Math.abs(t)>20){if(this._lastX=e.touches[0].pageX,this._tX<=this._tMin&&t<0||this._tX>=this._tMax&&t>0)return;this._tX+=t*Math.abs(this._lastX-this._initX)*.05,this._tX<this._tMin&&(this._tX=this._tMin),this._tX>this._tMax&&(this._tX=this._tMax),this._scaleAm.translateX(this._tX).step(),this.scaleAm=this._scaleAm.export()}}}};exports.default=_default},"6b92":function(e,t){e.exports="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAEAAAABACAYAAACqaXHeAAAAAXNSR0IArs4c6QAACQxJREFUeF7Vm31sE/cZx7/P2ZeQ2A5NAQOlHamqqu1a6IAkQJdKkARQKTAaCJDBJNppQttgCNRVbRxWXpZIA3WraDUq1q5rNSAwXgaUBohtAoM14KTQQkdHKsTatRSbQZbaebF990yXNCwOfrmf7cThJ/kP657Xz/3ufm/PEfq5fT19rMnQJmfBSFkkURYxZMUgeeRAhye77lxzP4cD6kuH1wsnjwIpeSo4nxn5BOSDYIniM0CAmwEPGJcJVMMGOm6tPd3UV3EmHYBnxoSRCNJsgGYxMDs5gdPHANeBcMpqd+1Kjs0uK0kD4J6aO5MNWEJMs4CodznB+LmRgK3DHA1bEzSUHADu4okFYHU5gIXJCEi/jeSAiLsHXJ0yKcdoVMqZ8RP9QfeFJDcyUdVwu2tvPNbjAuAuzFsKwssAcuJx2hc6xNgyzOn6mahtIQDaXTcYFC3xpaKO+km+ySjxs3fXNpzS6083gK8Kx402kvEggDF6jadKjpjXDnM2rNPjXxeA5oKCbH96xwcAHtJjNKUyTBVW55lKvTHEBMClpYbrN694mJGt12jK5JhetDrP/EbEf0wA7sK8lhizNxF/fSbLwPPDHa5XRB1EBXCtMM9OhCJRoymQX2l1uDbH4zciAHdRXhWAl+IxGk2HgBsMNDLDI0navJ98zBgK8FAChgCYCCBDr18Gfj7c4fq9XvnecmEBeKblzmGV9sdrNIxeLYEOq8z1w52uv8eye60of7JEmMSsDbc8NpI8gZclOiUOC8BdlHcCwJOxAo1xvZWYN7KEA1Z7w9l4bH0xeXJGRqayQgX/AsCoEBuM56xO19vx2O2pcxsAT3HuKmb6bYKGq0G8Md7Ee/vuPQGTgB8Ndbj+nGCMneohALocBc8DZI7XuMgkRNSHuzB3OYg8Vodrp6hu5Meox5Vv1o+qbTsxcjiY4prt9WXyyUo44kuQGVLQKTcrX5ok377RZ5WWtAIRp3di8iGPgN8u/5iAN7uT9u65/2Tg0mBdEO7U5EMABOzyMQBTet719tPWC63H7zGTEnXZW211uMpEestAku18CfLx9AeDAfVSuMDUG+nelm0PNLE3bVyY660gLkjW2z4VYDoBBOxpVQBHnfX5dud84G+6a3LIGCqw7ExFcnp8fgvAeBWgEbEU/Beyz/oOfedeqDQMYK+iGMeMrKu/EktvIF+nlmMYmqHIHr1Bsl/6puWthz9Vb8r1VmeDNkO7oxt12NPGSuCPRLNoP3LffMumy3tE9XrLT63yai/ffm8SY5HDZr5G7UcMTxkM0vuiEcjF2iFO4k0DQBw6+iRuVYcFViY6Kwafod7jvw5VbQL9iVwUeEyXbAyhVAEg4lJHuWU3BezGNQCtF0qG+X15WvBpIZ0IwikDADzvsJlf0XrAGwQsE0mGgD8ZiwPPiuhEkk0ZAMJmR7l5pdYDDgDaYaZIo01ysf8FEY0BBwC832GzzNUA7AXoGcFkNsvFgZWCOmHFU9UDAKpx2kwzKWBP2wjwL4WSYT4kTwtqp8AJt9QBwHanzbyYFLu8TAXeEMzkolwc+K6gzsDqAUSvO8tNK7RHoBigWsFk/HJxIF1QZ0ABIPAGh83yK2o7Muh+o0G5LJqMMT1wNz2Jm6J6veVT9ggwVjkrzK92LYZqZQUESSSZ19oeXbx69rntIjrhZFMFQGV1aV1F1judAPy18iUiPKgnGR+M3qXNUy7+O5hR37Bob8KLocJKn3bcnoTGa4WMMM1xVpgOdgFwyDuJsSCWgSMd955f7x03QmUaxoBXYWXMubK/pnw5XFjp1RZzEQ9QwuWlgsfU2SwXOgEE7WlzGbwvGoDyltwzx/z35IfIEK9tWLhX1zl8LLjxXi/c0DwdkvGImD5/5rRZOnv8rRVdwC63ARjU29Dnqtm3ovmJz9zqoMfDOGkFo6ChbE9cJz9iQYeXLqr0vsXAc4K2fue0mVeHAPDXyn8kQsj8fnvrA//c0vpIehBSlFogrm5YtDclm6JTq3xziFn4DFNVeWrdGktdaA9wGmdApcPdJF9syas/7h85SRfZFD0KhZW+kwB/X1eMt4T+3/1DAGh/Anb5+ifB7IyKlvHnvlZNTwgZ7mcIXaOH4Ju/MyF+zWmz3Bq9QnZ13nzv0aN/8D08QuE4C6H6CcLUSt/TBH5P6AbdEqaZTpuppvtvCIDv7ZibYyDDeQLiPhxFH0Mo+rV3NROES2E6uzthp6PcvKgnuNv29XJ3zFsFQoLH41wNpo3JHB0m7CodPLjp7dcBLInvzgNMUsGx8syQGsKwG5t51fNOcBIKJLQaAah0IBEQ46vnz5LA2uhUIgXv+8L8r3VewPCIOATa4rSZbqskDQsgd0fJHFASS2SIapn5sMRU7yrbHbVEJv+dZ4YEM4w5xFwM5jICbpt/ZH657qixPWe6AIQWSeVJ9jWWi711Im5tT9gxv4oo+nGZQAA9RW+AqZHAHiZyE7idwTkEyuGu2uOYJ1SasbT//KB2UHPJNH0xcKXTZqkIJxt1bz+3ep4dGLhlclLbQ02mqy/8l9iYGwkEAYeUgGlu3VoKCgPQFHKr57X07QcQ+u5hRCl1EDK/eqnG2JHz1O0ydNoYUOccXWtxRwEUPYDSXaWGKyp7GDygS2XTPYud6S3TtdPr7hrDz1VSZ9SVZ30aLUNdx1tjtv0wO90w8IulDb4J/8i89tN2YvkxImmKozxTK/CO2nQB0CyM21Yy2mCgAV8uT8EhSGueuenU8rm6zi10A9AgfDtTfJkG7gcT9g6lfcH5xYd071UKAejuS+N3lCwlIg3EwPhkhuFj0IbGst1CpfKd0+NYz0ik6529QTKUU8o/msJ+VZI2fLjgL43x5BI3gG5nE3aVFpCags/mCAclpq1nFu2Oc1XYlUHCALpB5O6cNxMqlkDCLHAffjiZpMS7404agFs9Yk/JSApgNog0EIKnzhE7cR0T/41Bpz5cuEdwAzRJw2A8z9fju0pHGVnNg0r5RKztKGu/yB9PM9pBuAZAWyN8BEg1HWnKyY9L9kWcycUTV0+dpPeAWAGNfXe6SSZzFqUbskhVssCSrBjILfu97tNLarRpd7+2/wEP02Nu/8ywkAAAAABJRU5ErkJggg=="},"6c57":function(e,t,n){var r=n("23e7"),a=n("da84");r({global:!0},{globalThis:a})},"6d61":function(e,t,n){"use strict";var r=n("23e7"),a=n("da84"),i=n("94ca"),o=n("6eeb"),u=n("f183"),s=n("2266"),c=n("19aa"),l=n("861d"),d=n("d039"),f=n("1c7e"),h=n("d44e"),p=n("7156");e.exports=function(e,t,n){var m=-1!==e.indexOf("Map"),v=-1!==e.indexOf("Weak"),g=m?"set":"add",_=a[e],y=_&&_.prototype,b=_,w={},k=function(e){var t=y[e];o(y,e,"add"==e?function(e){return t.call(this,0===e?0:e),this}:"delete"==e?function(e){return!(v&&!l(e))&&t.call(this,0===e?0:e)}:"get"==e?function(e){return v&&!l(e)?void 0:t.call(this,0===e?0:e)}:"has"==e?function(e){return!(v&&!l(e))&&t.call(this,0===e?0:e)}:function(e,n){return t.call(this,0===e?0:e,n),this})};if(i(e,"function"!=typeof _||!(v||y.forEach&&!d((function(){(new _).entries().next()})))))b=n.getConstructor(t,e,m,g),u.REQUIRED=!0;else if(i(e,!0)){var I=new b,x=I[g](v?{}:-0,1)!=I,R=d((function(){I.has(1)})),A=f((function(e){new _(e)})),E=!v&&d((function(){var e=new _,t=5;while(t--)e[g](t,t);return!e.has(-0)}));A||(b=t((function(t,n){c(t,b,e);var r=p(new _,t,b);return void 0!=n&&s(n,r[g],r,m),r})),b.prototype=y,y.constructor=b),(R||E)&&(k("delete"),k("has"),m&&k("get")),(E||x)&&k(g),v&&y.clear&&delete y.clear}return w[e]=b,r({global:!0,forced:b!=_},w),h(b,e),v||n.setStrong(b,e,m),b}},7037:function(e,t,n){function r(t){return"function"===typeof Symbol&&"symbol"===typeof Symbol.iterator?e.exports=r=function(e){return typeof e}:e.exports=r=function(e){return e&&"function"===typeof Symbol&&e.constructor===Symbol&&e!==Symbol.prototype?"symbol":typeof e},r(t)}n("a4d3"),n("e01a"),n("d28b"),n("d3b7"),n("3ca3"),n("ddb0"),e.exports=r},"74ab":function(e,t,n){"use strict";n.r(t);var r=n("f18b"),a=n("827c");for(var i in a)"default"!==i&&function(e){n.d(t,e,(function(){return a[e]}))}(i);n("d9b8");var o,u=n("f0c5"),s=Object(u["a"])(a["default"],r["b"],r["c"],!1,null,"6b109cce",null,!1,r["a"],o);t["default"]=s.exports},7646:function(e,t,n){"use strict";var r=n("4ea4");n("99af"),n("4de4"),n("4160"),n("d81d"),n("d3b7"),n("25f0"),Object.defineProperty(t,"__esModule",{value:!0}),t.setLogLevel=v,t.setUserLogHandler=g,t.Logger=t.LogLevel=void 0;var a,i,o=r(n("b85c")),u=r(n("d4ec")),s=r(n("bee2")),c=r(n("ade3")),l=[];t.LogLevel=i,function(e){e[e["DEBUG"]=0]="DEBUG",e[e["VERBOSE"]=1]="VERBOSE",e[e["INFO"]=2]="INFO",e[e["WARN"]=3]="WARN",e[e["ERROR"]=4]="ERROR",e[e["SILENT"]=5]="SILENT"}(i||(t.LogLevel=i={}));var d={debug:i.DEBUG,verbose:i.VERBOSE,info:i.INFO,warn:i.WARN,error:i.ERROR,silent:i.SILENT},f=i.INFO,h=(a={},(0,c.default)(a,i.DEBUG,"log"),(0,c.default)(a,i.VERBOSE,"log"),(0,c.default)(a,i.INFO,"info"),(0,c.default)(a,i.WARN,"warn"),(0,c.default)(a,i.ERROR,"error"),a),p=function(e,t){if(!(t<e.logLevel)){var n=(new Date).toISOString(),r=h[t];if(!r)throw new Error("Attempted to log a message with an invalid logType (value: ".concat(t,")"));for(var a,i=arguments.length,o=new Array(i>2?i-2:0),u=2;u<i;u++)o[u-2]=arguments[u];(a=console)[r].apply(a,["[".concat(n,"]  ").concat(e.name,":")].concat(o))}},m=function(){function e(t){(0,u.default)(this,e),this.name=t,this._logLevel=f,this._logHandler=p,this._userLogHandler=null,l.push(this)}return(0,s.default)(e,[{key:"setLogLevel",value:function(e){this._logLevel="string"===typeof e?d[e]:e}},{key:"debug",value:function(){for(var e=arguments.length,t=new Array(e),n=0;n<e;n++)t[n]=arguments[n];this._userLogHandler&&this._userLogHandler.apply(this,[this,i.DEBUG].concat(t)),this._logHandler.apply(this,[this,i.DEBUG].concat(t))}},{key:"log",value:function(){for(var e=arguments.length,t=new Array(e),n=0;n<e;n++)t[n]=arguments[n];this._userLogHandler&&this._userLogHandler.apply(this,[this,i.VERBOSE].concat(t)),this._logHandler.apply(this,[this,i.VERBOSE].concat(t))}},{key:"info",value:function(){for(var e=arguments.length,t=new Array(e),n=0;n<e;n++)t[n]=arguments[n];this._userLogHandler&&this._userLogHandler.apply(this,[this,i.INFO].concat(t)),this._logHandler.apply(this,[this,i.INFO].concat(t))}},{key:"warn",value:function(){for(var e=arguments.length,t=new Array(e),n=0;n<e;n++)t[n]=arguments[n];this._userLogHandler&&this._userLogHandler.apply(this,[this,i.WARN].concat(t)),this._logHandler.apply(this,[this,i.WARN].concat(t))}},{key:"error",value:function(){for(var e=arguments.length,t=new Array(e),n=0;n<e;n++)t[n]=arguments[n];this._userLogHandler&&this._userLogHandler.apply(this,[this,i.ERROR].concat(t)),this._logHandler.apply(this,[this,i.ERROR].concat(t))}},{key:"logLevel",get:function(){return this._logLevel},set:function(e){if(!(e in i))throw new TypeError('Invalid value "'.concat(e,'" assigned to `logLevel`'));this._logLevel=e}},{key:"logHandler",get:function(){return this._logHandler},set:function(e){if("function"!==typeof e)throw new TypeError("Value assigned to `logHandler` must be a function");this._logHandler=e}},{key:"userLogHandler",get:function(){return this._userLogHandler},set:function(e){this._userLogHandler=e}}]),e}();function v(e){l.forEach((function(t){t.setLogLevel(e)}))}function g(e,t){var n,r=(0,o.default)(l);try{var a=function(){var r=n.value,a=null;t&&t.level&&(a=d[t.level]),r.userLogHandler=null===e?null:function(t,n){for(var r=arguments.length,o=new Array(r>2?r-2:0),u=2;u<r;u++)o[u-2]=arguments[u];var s=o.map((function(e){if(null==e)return null;if("string"===typeof e)return e;if("number"===typeof e||"boolean"===typeof e)return e.toString();if(e instanceof Error)return e.message;try{return JSON.stringify(e)}catch(t){return null}})).filter((function(e){return e})).join(" ");n>=(null!==a&&void 0!==a?a:t.logLevel)&&e({level:i[n].toLowerCase(),message:s,args:o,type:t.name})}};for(r.s();!(n=r.n()).done;)a()}catch(u){r.e(u)}finally{r.f()}}t.Logger=m},"7e84":function(e,t,n){"use strict";function r(e){return t.default=r=Object.setPrototypeOf?Object.getPrototypeOf:function(e){return e.__proto__||Object.getPrototypeOf(e)},r(e)}n("3410"),n("131a"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=r},"827c":function(e,t,n){"use strict";n.r(t);var r=n("6b02"),a=n.n(r);for(var i in r)"default"!==i&&function(e){n.d(t,e,(function(){return r[e]}))}(i);t["default"]=a.a},"868a":function(e,t,n){"use strict";n.r(t);var r=n("3e6e"),a=n.n(r);for(var i in r)"default"!==i&&function(e){n.d(t,e,(function(){return r[e]}))}(i);t["default"]=a.a},"87ae":function(e,t,n){"use strict";Object.defineProperty(t,"__esModule",{value:!0}),t.default=void 0;var r={data:function(){return{disabled:!1,text:"获取验证码",runCode:null}},methods:{sendCode:function(){var e=this;if(!this.disabled){this.disabled=!0;var t=60;this.text=this.$t("other.residue")+" "+t+"s",this.runCode=setInterval((function(){t-=1,t<0&&clearInterval(e.runCode),e.text=e.$t("other.residue")+" "+t+"s",e.text<e.$t("other.residue")+" 0s"&&(e.disabled=!1,e.text=e.$t("other.again_get"))}),1e3)}}}};t.default=r},"883b":function(e,t,n){var r=n("24fb");t=r(!1),t.push([e.i,'@charset "UTF-8";\r\n/**\r\n * 这里是uni-app内置的常用样式变量\r\n *\r\n * uni-app 官方扩展插件及插件市场（https://ext.dcloud.net.cn）上很多三方插件均使用了这些样式变量\r\n * 如果你是插件开发者，建议你使用scss预处理，并在插件代码中直接使用这些变量（无需 import 这个文件），方便用户通过搭积木的方式开发整体风格一致的App\r\n *\r\n */\r\n/**\r\n * 如果你是App开发者（插件使用者），你可以通过修改这些变量来定制自己的插件主题，实现自定义主题功能\r\n *\r\n * 如果你的项目同样使用了scss预处理，你也可以直接在你的 scss 代码中使用如下变量，同时无需 import 这个文件\r\n */\r\n/* 颜色变量 */\r\n/* 行为相关颜色 */\r\n/* 背景颜色 */\r\n/* 边框颜色 */\r\n/* 尺寸变量 */\r\n/* 文字尺寸 */\r\n/* 图片尺寸 */\r\n/* Border Radius */\r\n/* 水平间距 */\r\n/* 垂直间距 */\r\n/* 透明度 */\r\n/* 文章场景相关 */.uni-input-placeholder[data-v-ad899d52]{font-size:%?28?%}.code img[data-v-ad899d52]{width:100%;height:100%}.acea-row.row-middle uni-input[data-v-ad899d52]{margin-left:%?20?%}.acea-row.row-middle .number[data-v-ad899d52]{display:flex;align-items:center;justify-content:center;width:%?120?%}.settlementAgreement[data-v-ad899d52]{width:100%;height:100%;position:fixed;top:0;left:0;background:rgba(0,0,0,.5);z-index:10}.protocol_text[data-v-ad899d52]{color:#999;font-size:%?24?%}.settlementAgreement .setAgCount[data-v-ad899d52]{background:#fff;width:%?656?%;height:458px;position:absolute;top:50%;left:50%;border-radius:%?12?%;-webkit-border-radius:%?12?%;padding:%?52?%;-webkit-transform:translate(-50%,-50%);-moz-transform:translate(-50%,-50%);transform:translate(-50%,-50%);overflow:hidden}.settlementAgreement .setAgCount .content[data-v-ad899d52]{height:%?900?%;overflow-y:scroll}.settlementAgreement .setAgCount .content[data-v-ad899d52] p{font-size:13px;line-height:22px}.settlementAgreement .setAgCount .content[data-v-ad899d52] img{max-width:100%}.settlementAgreement .setAgCount .icon[data-v-ad899d52]{font-size:%?42?%;color:#b4b1b4;position:absolute;top:%?15?%;right:%?15?%}.settlementAgreement .setAgCount .title[data-v-ad899d52]{color:#333;font-size:%?32?%;text-align:center;font-weight:700}.settlementAgreement .setAgCount .content[data-v-ad899d52]{margin-top:%?32?%;color:#333;font-size:%?26?%;line-height:22px;text-align:justify;text-justify:distribute-all-lines;height:%?756?%;overflow-y:scroll}.protocol[data-v-ad899d52]{margin-top:%?30?%}.protocol_text .font_pro[data-v-ad899d52]{color:#f35446;font-size:%?24?%}.appLogin .hds[data-v-ad899d52]{display:flex;justify-content:center;align-items:center;font-size:%?24?%;color:#b4b4b4}.appLogin .hds .line[data-v-ad899d52]{width:%?68?%;height:%?1?%;background:#ccc}.appLogin .hds p[data-v-ad899d52]{margin:0 %?20?%}.appLogin .btn-wrapper[data-v-ad899d52]{display:flex;align-items:center;justify-content:center;margin-top:%?30?%}.appLogin .btn-wrapper .btn[data-v-ad899d52]{display:flex;align-items:center;justify-content:center;width:%?68?%;height:%?68?%;border-radius:50%}.appLogin .btn-wrapper .apple-btn[data-v-ad899d52]{display:flex;align-items:center;justify-content:center;width:%?246?%;height:%?66?%;margin-left:%?10?%;background:#eaeaea;border-radius:%?34?%;font-size:%?24?%}.appLogin .btn-wrapper .apple-btn .icon-s-pingguo[data-v-ad899d52]{color:#333;margin-right:%?10?%;font-size:%?34?%}.appLogin .btn-wrapper .iconfont[data-v-ad899d52]{font-size:%?40?%;color:#fff}.appLogin .btn-wrapper .wx[data-v-ad899d52]{margin-right:%?30?%;background-color:#61c64f}.appLogin .btn-wrapper .mima[data-v-ad899d52]{background-color:#28b3e9}.appLogin .btn-wrapper .yanzheng[data-v-ad899d52]{background-color:#f89c23}.code img[data-v-ad899d52]{width:100%;height:100%}.acea-row.row-middle uni-input[data-v-ad899d52]{margin-left:%?20?%;display:block}.login-wrapper[data-v-ad899d52]{padding:%?30?%}.login-wrapper .shading[data-v-ad899d52]{display:flex;align-items:center;justify-content:center;width:100%;margin-top:%?200?%}.login-wrapper .shading uni-image[data-v-ad899d52]{width:%?180?%;height:%?180?%}.login-wrapper .whiteBg[data-v-ad899d52]{margin-top:%?100?%}.login-wrapper .whiteBg .list[data-v-ad899d52]{border-radius:%?16?%;overflow:hidden}.login-wrapper .whiteBg .list .item[data-v-ad899d52]{border-bottom:1px solid #f0f0f0;background:#fff}.login-wrapper .whiteBg .list .item .row-middle[data-v-ad899d52]{position:relative;padding:%?16?% %?45?%}.login-wrapper .whiteBg .list .item .row-middle uni-input[data-v-ad899d52]{flex:1;font-size:%?28?%;height:%?80?%}.login-wrapper .whiteBg .list .item .row-middle .code[data-v-ad899d52]{position:absolute;right:%?30?%;top:50%;color:#fb5410;font-size:%?26?%;-webkit-transform:translateY(-50%);transform:translateY(-50%)}.login-wrapper .whiteBg .logon[data-v-ad899d52]{display:flex;align-items:center;justify-content:center;width:100%;height:%?86?%;margin-top:%?80?%;background-color:#fb5410;border-radius:%?120?%;color:#fff;font-size:%?30?%}.login-wrapper .whiteBg .tips[data-v-ad899d52]{margin:%?30?%;text-align:center;color:#999;font-size:%?26?%}.down[data-v-ad899d52]{transition:.3s;transition-timing-function:ease;-webkit-transform:rotate(-180deg);transform:rotate(-180deg)}.up[data-v-ad899d52]{transition:.3s;transition-timing-function:ease;-webkit-transform:rotate(0deg);transform:rotate(0deg)}.scroll-div[data-v-ad899d52]{position:relative}.scroll-div .scroll-view[data-v-ad899d52]{position:absolute;top:38%;left:0;width:%?400?%;background-color:rgba(0,0,0,.7);border-radius:%?6?%;z-index:99;color:hsla(0,0%,100%,.77)}.scroll-div .scroll-view .country_item[data-v-ad899d52]{padding:%?4?% 0 %?4?% %?15?%;font-size:%?28?%}',""]),e.exports=t},"89d2":function(e,t,n){"use strict";n.d(t,"b",(function(){return a})),n.d(t,"c",(function(){return i})),n.d(t,"a",(function(){return r}));var r={jyfParser:n("74ab").default},a=function(){var e=this,t=e.$createElement,r=e._self._c||t;return r("div",{staticClass:"register absolute",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.countryShow=!1}}},[r("div",{staticClass:"shading"},[r("div",{staticClass:"pictrue acea-row row-center-wrapper"},[e.logoUrl?r("v-uni-image",{attrs:{src:e.logoUrl}}):e._e()],1)]),1===e.formItem?r("div",{staticClass:"whiteBg"},[r("div",{staticClass:"title acea-row row-center-wrapper"},e._l(e.navList,(function(t,n){return r("div",{key:n,staticClass:"item",class:e.current===n?"on":"",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.navTap(n)}}},[e._v(e._s(t))])})),0),r("div",{staticClass:"list",attrs:{hidden:0!==e.current}},[r("v-uni-form",{on:{submit:function(t){t.preventDefault(),arguments[0]=t=e.$handleEvent(t),e.submit.apply(void 0,arguments)}}},[r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("v-uni-image",{attrs:{src:"/static/images/4-001.png"}}),r("v-uni-input",{attrs:{type:"text",placeholder:e.$t("other.account"),required:!0},model:{value:e.account,callback:function(t){e.account=t},expression:"account"}})],1)]),r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("v-uni-image",{attrs:{src:"/static/images/code_2.png"}}),r("v-uni-input",{attrs:{type:"password",placeholder:e.$t("login.password"),required:!0},model:{value:e.password,callback:function(t){e.password=t},expression:"password"}})],1)])]),r("v-uni-navigator",{staticClass:"forgetPwd",attrs:{"hover-class":"none",url:"/pages/users/retrievePassword/index"}},[r("span",{staticClass:"iconfont icon-wenti"}),e._v(e._s(e.$t("login.forget_pwd")))])],1),r("div",{staticClass:"list",attrs:{hidden:1!==e.current}},[r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("v-uni-image",{attrs:{src:"/static/images/phone_1.png"}}),r("v-uni-input",{attrs:{type:"text",placeholder:e.$t("login.phone")},model:{value:e.account,callback:function(t){e.account=t},expression:"account"}})],1)]),r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("v-uni-image",{attrs:{src:"/static/images/code_2.png"}}),r("v-uni-input",{staticClass:"codeIput",attrs:{type:"text",placeholder:e.$t("login.code")},model:{value:e.captcha,callback:function(t){e.captcha=t},expression:"captcha"}}),r("v-uni-button",{staticClass:"code",class:!0===e.disabled?"on":"",attrs:{disabled:e.disabled},on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.code.apply(void 0,arguments)}}},[e._v(e._s(e.text))])],1)]),e.isShowCode?r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("v-uni-image",{attrs:{src:"/static/images/code_2.png"}}),r("v-uni-input",{staticClass:"codeIput",attrs:{type:"text",placeholder:e.$t("login.code")},model:{value:e.codeVal,callback:function(t){e.codeVal=t},expression:"codeVal"}}),r("div",{staticClass:"code",on:{click:function(t){arguments[0]=t=e.$handleEvent(t)}}},[r("v-uni-image",{staticClass:"code-img",attrs:{src:e.codeUrl}})],1)],1)]):e._e()]),r("div",{staticClass:"protocol acea-row row-between-wrapper"},[r("v-uni-checkbox-group",{staticClass:"checkgroup",on:{change:function(t){arguments[0]=t=e.$handleEvent(t),e.isAgree=!e.isAgree}}},[r("v-uni-checkbox",{staticClass:"checkbox",attrs:{checked:!!e.isAgree}}),r("v-uni-text",{staticClass:"protocol_text"},[e._v(e._s(e.$t("login.read_agree"))),r("v-uni-text",{staticClass:"font_pro",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.showAgreement=!0,e.isAgree=!0}}},[e._v("《"+e._s(e.$t("login.user_agreement"))+"》")])],1)],1)],1),r("div",{staticClass:"logon",attrs:{hidden:1!==e.current},on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.loginMobile.apply(void 0,arguments)}}},[e._v(e._s(e.$t("login.login")))]),r("div",{staticClass:"logon",attrs:{hidden:1===e.current},on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.submit.apply(void 0,arguments)}}},[e._v(e._s(e.$t("login.login")))]),r("div",{staticClass:"tip"},[e._v(e._s(e.$t("login.no_account"))+"?"),r("span",{staticClass:"font-color-red",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.formItem=2}}},[e._v(e._s(e.$t("login.register_hand")))])]),r("div",{staticClass:"other_login",staticStyle:{"text-align":"center","margin-top":"-20rpx",display:"flex","justify-content":"center"}},[r("div",{on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.login.apply(void 0,arguments)}}},[r("img",{staticStyle:{width:"50rpx",height:"50rpx"},attrs:{src:n("6b92")}})]),r("div",{staticStyle:{width:"30rpx"}}),r("img",{staticStyle:{width:"50rpx",height:"50rpx"},attrs:{src:n("e02e")},on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.facebookLogin.apply(void 0,arguments)}}})])]):2===e.formItem?r("div",{staticClass:"whiteBg"},[r("div",{staticClass:"title"},[e._v(e._s(e.$t("login.register_account")))]),r("div",{staticClass:"list"},[r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("v-uni-image",{attrs:{src:"/static/images/email.png"}}),r("v-uni-input",{attrs:{type:"text",placeholder:e.$t("other.input_email")},model:{value:e.account,callback:function(t){e.account=t},expression:"account"}})],1)]),r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("v-uni-image",{attrs:{src:"/static/images/code_2.png"}}),r("v-uni-input",{staticClass:"codeIput",attrs:{type:"text",placeholder:e.$t("login.code")},model:{value:e.captcha,callback:function(t){e.captcha=t},expression:"captcha"}}),r("v-uni-button",{staticClass:"code",class:!0===e.disabled?"on":"",attrs:{disabled:e.disabled},on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.code.apply(void 0,arguments)}}},[e._v(e._s(e.text))])],1)]),e.isShowCode?r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("v-uni-image",{attrs:{src:"/static/images/code_2.png"}}),r("v-uni-input",{staticClass:"codeIput",attrs:{type:"text",placeholder:e.$t("login.code")},model:{value:e.codeVal,callback:function(t){e.codeVal=t},expression:"codeVal"}}),r("div",{staticClass:"code",on:{click:function(t){arguments[0]=t=e.$handleEvent(t)}}},[r("v-uni-image",{staticClass:"code-img",attrs:{src:e.codeUrl}})],1)],1)]):e._e()]),r("div",{staticClass:"protocol acea-row row-between-wrapper"},[r("v-uni-checkbox-group",{staticClass:"checkgroup",on:{change:function(t){arguments[0]=t=e.$handleEvent(t),e.isAgree=!e.isAgree}}},[r("v-uni-checkbox",{staticClass:"checkbox",attrs:{checked:!!e.isAgree}}),r("v-uni-text",{staticClass:"protocol_text"},[e._v(e._s(e.$t("login.read_agree"))),r("v-uni-text",{staticClass:"font_pro",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.showAgreement=!0,e.isAgree=!0}}},[e._v("《"+e._s(e.$t("login.user_agreement"))+"》")])],1)],1)],1),r("div",{staticClass:"logon",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.register.apply(void 0,arguments)}}},[e._v(e._s(e.$t("login.register")))]),r("div",{staticClass:"tip"},[e._v(e._s(e.$t("login.existing_account"))+"?"),r("span",{staticClass:"font-color-red",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.formItem=1}}},[e._v(e._s(e.$t("login.hand_login")))])]),r("div",{staticClass:"other_login",staticStyle:{"text-align":"center","margin-top":"-20rpx",display:"flex","justify-content":"center"}},[r("div",{on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.login.apply(void 0,arguments)}}},[r("img",{staticStyle:{width:"50rpx",height:"50rpx"},attrs:{src:n("6b92")}})]),r("div",{staticStyle:{width:"30rpx"}}),r("img",{staticStyle:{width:"50rpx",height:"50rpx"},attrs:{src:n("e02e")},on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.facebookLogin.apply(void 0,arguments)}}})])]):r("div",{staticClass:"whiteBg"},[r("div",{staticClass:"title"},[e._v(e._s(e.$t("other.bind_phone")))]),r("div",{staticClass:"list"},[r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("div",{staticClass:"number",on:{click:function(t){t.stopPropagation(),arguments[0]=t=e.$handleEvent(t),e.countryShow=!e.countryShow}}},[r("div",[e._v(e._s(e.areaCode))]),r("img",{class:e.countryShow?"down":"up",staticStyle:{width:"30rpx",height:"30rpx","margin-left":"10rpx"},attrs:{src:n("d3f1")}})]),r("v-uni-input",{attrs:{type:"text",placeholder:e.$t("login.phone")},model:{value:e.account,callback:function(t){e.account=t},expression:"account"}})],1)]),r("div",{staticClass:"scroll-div"},[e.countryShow?r("v-uni-scroll-view",{staticClass:"scroll-view",staticStyle:{height:"420rpx",padding:"15rpx 0"},attrs:{"scroll-top":0,"scroll-y":"true"}},e._l(e.country,(function(t,n){return r("div",{key:n,staticClass:"country_item",on:{click:function(n){arguments[0]=n=e.$handleEvent(n),e.chooseCountry(t)}}},[0===e.lang?r("span",[e._v(e._s(t.area_code+" ("+t.name_cn+")"))]):e._e(),1===e.lang?r("span",[e._v(e._s(t.area_code+" ("+t.name_en+")"))]):e._e(),2===e.lang?r("span",[e._v(e._s(t.area_code+" ("+t.name_es+")"))]):e._e()])})),0):e._e()],1),r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("v-uni-image",{attrs:{src:"/static/images/code_1.png"}}),r("v-uni-input",{attrs:{type:"password",placeholder:e.$t("login.password")},model:{value:e.password,callback:function(t){e.password=t},expression:"password"}})],1)]),r("div",{staticClass:"item"},[r("div",{staticClass:"acea-row row-middle"},[r("v-uni-image",{attrs:{src:"/static/images/code_2.png"}}),r("v-uni-input",{staticClass:"codeIput",attrs:{type:"text",placeholder:e.$t("login.code")},model:{value:e.captcha,callback:function(t){e.captcha=t},expression:"captcha"}}),r("v-uni-button",{staticClass:"code",class:!0===e.disabled?"on":"",attrs:{disabled:e.disabled},on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.code.apply(void 0,arguments)}}},[e._v(e._s(e.text))])],1)])]),r("div",{staticClass:"protocol acea-row row-between-wrapper"},[r("v-uni-checkbox-group",{staticClass:"checkgroup",on:{change:function(t){arguments[0]=t=e.$handleEvent(t),e.isAgree=!e.isAgree}}},[r("v-uni-checkbox",{staticClass:"checkbox",attrs:{checked:!!e.isAgree}}),r("v-uni-text",{staticClass:"protocol_text"},[e._v(e._s(e.$t("login.read_agree"))),r("v-uni-text",{staticClass:"font_pro",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.showAgreement=!0,e.isAgree=!0}}},[e._v("《"+e._s(e.$t("login.user_agreement"))+"》")])],1)],1)],1),r("div",{staticClass:"logon",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.bindPhone.apply(void 0,arguments)}}},[e._v(e._s(e.$t("other.sure")))]),r("div",{staticClass:"tip"},[e._v(e._s(e.$t("login.existing_account"))+"?"),r("span",{staticClass:"font-color-red",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.formItem=1}}},[e._v(e._s(e.$t("login.hand_login")))])])]),r("div",{staticClass:"bottom"}),e.showAgreement?r("v-uni-view",{staticClass:"settlementAgreement"},[r("v-uni-view",{staticClass:"setAgCount"},[r("i",{staticClass:"icon iconfont icon-cha",on:{click:function(t){arguments[0]=t=e.$handleEvent(t),e.showAgreement=!1}}}),r("div",{staticClass:"title"},[e._v(e._s(e.$t("login.user_agreement")))]),r("v-uni-view",{staticClass:"content"},[r("jyf-parser",{ref:"article",attrs:{html:e.agreement,"tag-style":e.tagStyle}})],1)],1)],1):e._e()],1)},i=[]},"8a79":function(e,t,n){"use strict";var r=n("23e7"),a=n("06cf").f,i=n("50c4"),o=n("5a34"),u=n("1d80"),s=n("ab13"),c=n("c430"),l="".endsWith,d=Math.min,f=s("endsWith"),h=!c&&!f&&!!function(){var e=a(String.prototype,"endsWith");return e&&!e.writable}();r({target:"String",proto:!0,forced:!h&&!f},{endsWith:function(e){var t=String(u(this));o(e);var n=arguments.length>1?arguments[1]:void 0,r=i(t.length),a=void 0===n?r:d(i(n),r),s=String(e);return l?l.call(t,s,a):t.slice(a-s.length,a)===s}})},9072:function(e,t,n){"use strict";n("4ec9"),n("d3b7"),n("3ca3"),n("ddb0"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=s;var r=u(n("7e84")),a=u(n("b380")),i=u(n("fa955")),o=u(n("4478"));function u(e){return e&&e.__esModule?e:{default:e}}function s(e){var n="function"===typeof Map?new Map:void 0;return t.default=s=function(e){if(null===e||!(0,i.default)(e))return e;if("function"!==typeof e)throw new TypeError("Super expression must either be null or a function");if("undefined"!==typeof n){if(n.has(e))return n.get(e);n.set(e,t)}function t(){return(0,o.default)(e,arguments,(0,r.default)(this).constructor)}return t.prototype=Object.create(e.prototype,{constructor:{value:t,enumerable:!1,writable:!0,configurable:!0}}),(0,a.default)(t,e)},s(e)}},"96d0":function(e,t,n){function r(e){for(var t={},n=e.split(","),r=n.length;r--;)t[n[r]]=!0;return t}n("ac1f"),n("1276"),e.exports={filter:null,highlight:null,onText:null,blankChar:r(" , ,\t,\r,\n,\f"),blockTags:r("address,article,aside,body,caption,center,cite,footer,header,html,nav,section,pre"),ignoreTags:r("area,base,basefont,canvas,command,frame,input,isindex,keygen,link,map,meta,param,script,source,style,svg,textarea,title,track,use,wbr,embed,iframe"),richOnlyTags:r("a,colgroup,fieldset,legend,picture,table"),selfClosingTags:r("area,base,basefont,br,col,circle,ellipse,embed,frame,hr,img,input,isindex,keygen,line,link,meta,param,path,polygon,rect,source,track,use,wbr"),trustAttrs:r("align,alt,app-id,author,autoplay,border,cellpadding,cellspacing,class,color,colspan,controls,data-src,dir,face,height,href,id,ignore,loop,media,muted,name,path,poster,rowspan,size,span,src,start,style,type,unit-id,width,xmlns"),boolAttrs:r("autoplay,controls,ignore,loop,muted"),trustTags:r("a,abbr,ad,audio,b,blockquote,br,code,col,colgroup,dd,del,dl,dt,div,em,fieldset,h1,h2,h3,h4,h5,h6,hr,i,img,ins,label,legend,li,ol,p,q,source,span,strong,sub,sup,table,tbody,td,tfoot,th,thead,tr,title,ul,video"),userAgentStyles:{address:"font-style:italic",big:"display:inline;font-size:1.2em",blockquote:"background-color:#f6f6f6;border-left:3px solid #dbdbdb;color:#6c6c6c;padding:5px 0 5px 10px",caption:"display:table-caption;text-align:center",center:"text-align:center",cite:"font-style:italic",dd:"margin-left:40px",img:"max-width:100%",mark:"background-color:yellow",picture:"max-width:100%",pre:"font-family:monospace;white-space:pre;overflow:scroll",s:"text-decoration:line-through",small:"display:inline;font-size:0.8em",u:"text-decoration:underline"}}},"99de":function(e,t,n){"use strict";Object.defineProperty(t,"__esModule",{value:!0}),t.default=o;var r=i(n("53ca")),a=i(n("257e"));function i(e){return e&&e.__esModule?e:{default:e}}function o(e,t){return!t||"object"!==(0,r.default)(t)&&"function"!==typeof t?(0,a.default)(e):t}},"9a0c":function(e,t,n){var r=n("342f");e.exports=/Version\/10\.\d+(\.\d+)?( Mobile\/\w+)? Safari\//.test(r)},"9ab4":function(e,t,n){"use strict";n.r(t),n.d(t,"__extends",(function(){return a})),n.d(t,"__assign",(function(){return i})),n.d(t,"__rest",(function(){return o})),n.d(t,"__decorate",(function(){return u})),n.d(t,"__param",(function(){return s})),n.d(t,"__metadata",(function(){return c})),n.d(t,"__awaiter",(function(){return l})),n.d(t,"__generator",(function(){return d})),n.d(t,"__createBinding",(function(){return f})),n.d(t,"__exportStar",(function(){return h})),n.d(t,"__values",(function(){return p})),n.d(t,"__read",(function(){return m})),n.d(t,"__spread",(function(){return v})),n.d(t,"__spreadArrays",(function(){return g})),n.d(t,"__await",(function(){return _})),n.d(t,"__asyncGenerator",(function(){return y})),n.d(t,"__asyncDelegator",(function(){return b})),n.d(t,"__asyncValues",(function(){return w})),n.d(t,"__makeTemplateObject",(function(){return k})),n.d(t,"__importStar",(function(){return I})),n.d(t,"__importDefault",(function(){return x})),n.d(t,"__classPrivateFieldGet",(function(){return R})),n.d(t,"__classPrivateFieldSet",(function(){return A}));
/*! *****************************************************************************
Copyright (c) Microsoft Corporation.

Permission to use, copy, modify, and/or distribute this software for any
purpose with or without fee is hereby granted.

THE SOFTWARE IS PROVIDED "AS IS" AND THE AUTHOR DISCLAIMS ALL WARRANTIES WITH
REGARD TO THIS SOFTWARE INCLUDING ALL IMPLIED WARRANTIES OF MERCHANTABILITY
AND FITNESS. IN NO EVENT SHALL THE AUTHOR BE LIABLE FOR ANY SPECIAL, DIRECT,
INDIRECT, OR CONSEQUENTIAL DAMAGES OR ANY DAMAGES WHATSOEVER RESULTING FROM
LOSS OF USE, DATA OR PROFITS, WHETHER IN AN ACTION OF CONTRACT, NEGLIGENCE OR
OTHER TORTIOUS ACTION, ARISING OUT OF OR IN CONNECTION WITH THE USE OR
PERFORMANCE OF THIS SOFTWARE.
***************************************************************************** */
var r=function(e,t){return r=Object.setPrototypeOf||{__proto__:[]}instanceof Array&&function(e,t){e.__proto__=t}||function(e,t){for(var n in t)t.hasOwnProperty(n)&&(e[n]=t[n])},r(e,t)};function a(e,t){function n(){this.constructor=e}r(e,t),e.prototype=null===t?Object.create(t):(n.prototype=t.prototype,new n)}var i=function(){return i=Object.assign||function(e){for(var t,n=1,r=arguments.length;n<r;n++)for(var a in t=arguments[n],t)Object.prototype.hasOwnProperty.call(t,a)&&(e[a]=t[a]);return e},i.apply(this,arguments)};function o(e,t){var n={};for(var r in e)Object.prototype.hasOwnProperty.call(e,r)&&t.indexOf(r)<0&&(n[r]=e[r]);if(null!=e&&"function"===typeof Object.getOwnPropertySymbols){var a=0;for(r=Object.getOwnPropertySymbols(e);a<r.length;a++)t.indexOf(r[a])<0&&Object.prototype.propertyIsEnumerable.call(e,r[a])&&(n[r[a]]=e[r[a]])}return n}function u(e,t,n,r){var a,i=arguments.length,o=i<3?t:null===r?r=Object.getOwnPropertyDescriptor(t,n):r;if("object"===typeof Reflect&&"function"===typeof Reflect.decorate)o=Reflect.decorate(e,t,n,r);else for(var u=e.length-1;u>=0;u--)(a=e[u])&&(o=(i<3?a(o):i>3?a(t,n,o):a(t,n))||o);return i>3&&o&&Object.defineProperty(t,n,o),o}function s(e,t){return function(n,r){t(n,r,e)}}function c(e,t){if("object"===typeof Reflect&&"function"===typeof Reflect.metadata)return Reflect.metadata(e,t)}function l(e,t,n,r){function a(e){return e instanceof n?e:new n((function(t){t(e)}))}return new(n||(n=Promise))((function(n,i){function o(e){try{s(r.next(e))}catch(t){i(t)}}function u(e){try{s(r["throw"](e))}catch(t){i(t)}}function s(e){e.done?n(e.value):a(e.value).then(o,u)}s((r=r.apply(e,t||[])).next())}))}function d(e,t){var n,r,a,i,o={label:0,sent:function(){if(1&a[0])throw a[1];return a[1]},trys:[],ops:[]};return i={next:u(0),throw:u(1),return:u(2)},"function"===typeof Symbol&&(i[Symbol.iterator]=function(){return this}),i;function u(e){return function(t){return s([e,t])}}function s(i){if(n)throw new TypeError("Generator is already executing.");while(o)try{if(n=1,r&&(a=2&i[0]?r["return"]:i[0]?r["throw"]||((a=r["return"])&&a.call(r),0):r.next)&&!(a=a.call(r,i[1])).done)return a;switch(r=0,a&&(i=[2&i[0],a.value]),i[0]){case 0:case 1:a=i;break;case 4:return o.label++,{value:i[1],done:!1};case 5:o.label++,r=i[1],i=[0];continue;case 7:i=o.ops.pop(),o.trys.pop();continue;default:if(a=o.trys,!(a=a.length>0&&a[a.length-1])&&(6===i[0]||2===i[0])){o=0;continue}if(3===i[0]&&(!a||i[1]>a[0]&&i[1]<a[3])){o.label=i[1];break}if(6===i[0]&&o.label<a[1]){o.label=a[1],a=i;break}if(a&&o.label<a[2]){o.label=a[2],o.ops.push(i);break}a[2]&&o.ops.pop(),o.trys.pop();continue}i=t.call(e,o)}catch(u){i=[6,u],r=0}finally{n=a=0}if(5&i[0])throw i[1];return{value:i[0]?i[1]:void 0,done:!0}}}function f(e,t,n,r){void 0===r&&(r=n),e[r]=t[n]}function h(e,t){for(var n in e)"default"===n||t.hasOwnProperty(n)||(t[n]=e[n])}function p(e){var t="function"===typeof Symbol&&Symbol.iterator,n=t&&e[t],r=0;if(n)return n.call(e);if(e&&"number"===typeof e.length)return{next:function(){return e&&r>=e.length&&(e=void 0),{value:e&&e[r++],done:!e}}};throw new TypeError(t?"Object is not iterable.":"Symbol.iterator is not defined.")}function m(e,t){var n="function"===typeof Symbol&&e[Symbol.iterator];if(!n)return e;var r,a,i=n.call(e),o=[];try{while((void 0===t||t-- >0)&&!(r=i.next()).done)o.push(r.value)}catch(u){a={error:u}}finally{try{r&&!r.done&&(n=i["return"])&&n.call(i)}finally{if(a)throw a.error}}return o}function v(){for(var e=[],t=0;t<arguments.length;t++)e=e.concat(m(arguments[t]));return e}function g(){for(var e=0,t=0,n=arguments.length;t<n;t++)e+=arguments[t].length;var r=Array(e),a=0;for(t=0;t<n;t++)for(var i=arguments[t],o=0,u=i.length;o<u;o++,a++)r[a]=i[o];return r}function _(e){return this instanceof _?(this.v=e,this):new _(e)}function y(e,t,n){if(!Symbol.asyncIterator)throw new TypeError("Symbol.asyncIterator is not defined.");var r,a=n.apply(e,t||[]),i=[];return r={},o("next"),o("throw"),o("return"),r[Symbol.asyncIterator]=function(){return this},r;function o(e){a[e]&&(r[e]=function(t){return new Promise((function(n,r){i.push([e,t,n,r])>1||u(e,t)}))})}function u(e,t){try{s(a[e](t))}catch(n){d(i[0][3],n)}}function s(e){e.value instanceof _?Promise.resolve(e.value.v).then(c,l):d(i[0][2],e)}function c(e){u("next",e)}function l(e){u("throw",e)}function d(e,t){e(t),i.shift(),i.length&&u(i[0][0],i[0][1])}}function b(e){var t,n;return t={},r("next"),r("throw",(function(e){throw e})),r("return"),t[Symbol.iterator]=function(){return this},t;function r(r,a){t[r]=e[r]?function(t){return(n=!n)?{value:_(e[r](t)),done:"return"===r}:a?a(t):t}:a}}function w(e){if(!Symbol.asyncIterator)throw new TypeError("Symbol.asyncIterator is not defined.");var t,n=e[Symbol.asyncIterator];return n?n.call(e):(e="function"===typeof p?p(e):e[Symbol.iterator](),t={},r("next"),r("throw"),r("return"),t[Symbol.asyncIterator]=function(){return this},t);function r(n){t[n]=e[n]&&function(t){return new Promise((function(r,i){t=e[n](t),a(r,i,t.done,t.value)}))}}function a(e,t,n,r){Promise.resolve(r).then((function(t){e({value:t,done:n})}),t)}}function k(e,t){return Object.defineProperty?Object.defineProperty(e,"raw",{value:t}):e.raw=t,e}function I(e){if(e&&e.__esModule)return e;var t={};if(null!=e)for(var n in e)Object.hasOwnProperty.call(e,n)&&(t[n]=e[n]);return t.default=e,t}function x(e){return e&&e.__esModule?e:{default:e}}function R(e,t){if(!t.has(e))throw new TypeError("attempted to get private field on non-instance");return t.get(e)}function A(e,t,n){if(!t.has(e))throw new TypeError("attempted to set private field on non-instance");return t.set(e,n),n}},acac:function(e,t,n){"use strict";var r=n("e2cc"),a=n("f183").getWeakData,i=n("825a"),o=n("861d"),u=n("19aa"),s=n("2266"),c=n("b727"),l=n("5135"),d=n("69f3"),f=d.set,h=d.getterFor,p=c.find,m=c.findIndex,v=0,g=function(e){return e.frozen||(e.frozen=new _)},_=function(){this.entries=[]},y=function(e,t){return p(e.entries,(function(e){return e[0]===t}))};_.prototype={get:function(e){var t=y(this,e);if(t)return t[1]},has:function(e){return!!y(this,e)},set:function(e,t){var n=y(this,e);n?n[1]=t:this.entries.push([e,t])},delete:function(e){var t=m(this.entries,(function(t){return t[0]===e}));return~t&&this.entries.splice(t,1),!!~t}},e.exports={getConstructor:function(e,t,n,c){var d=e((function(e,r){u(e,d,t),f(e,{type:t,id:v++,frozen:void 0}),void 0!=r&&s(r,e[c],e,n)})),p=h(t),m=function(e,t,n){var r=p(e),o=a(i(t),!0);return!0===o?g(r).set(t,n):o[r.id]=n,e};return r(d.prototype,{delete:function(e){var t=p(this);if(!o(e))return!1;var n=a(e);return!0===n?g(t)["delete"](e):n&&l(n,t.id)&&delete n[t.id]},has:function(e){var t=p(this);if(!o(e))return!1;var n=a(e);return!0===n?g(t).has(e):n&&l(n,t.id)}}),r(d.prototype,n?{get:function(e){var t=p(this);if(o(e)){var n=a(e);return!0===n?g(t).get(e):n?n[t.id]:void 0}},set:function(e,t){return m(this,e,t)}}:{add:function(e){return m(this,e,!0)}}),d}}},b380:function(e,t,n){"use strict";function r(e,n){return t.default=r=Object.setPrototypeOf||function(e,t){return e.__proto__=t,e},r(e,n)}n("131a"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=r},b85c:function(e,t,n){"use strict";n("a4d3"),n("e01a"),n("d28b"),n("d3b7"),n("3ca3"),n("ddb0"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=i;var r=a(n("06c5"));function a(e){return e&&e.__esModule?e:{default:e}}function i(e,t){var n;if("undefined"===typeof Symbol||null==e[Symbol.iterator]){if(Array.isArray(e)||(n=(0,r.default)(e))||t&&e&&"number"===typeof e.length){n&&(e=n);var a=0,i=function(){};return{s:i,n:function(){return a>=e.length?{done:!0}:{done:!1,value:e[a++]}},e:function(e){throw e},f:i}}throw new TypeError("Invalid attempt to iterate non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method.")}var o,u=!0,s=!1;return{s:function(){n=e[Symbol.iterator]()},n:function(){var e=n.next();return u=e.done,e},e:function(e){s=!0,o=e},f:function(){try{u||null==n["return"]||n["return"]()}finally{if(s)throw o}}}}},ba9a:function(e,t,n){var r=n("883b");r.__esModule&&(r=r.default),"string"===typeof r&&(r=[[e.i,r,""]]),r.locals&&(e.exports=r.locals);var a=n("4f06").default;a("4e9314c7",r,!0,{sourceMap:!1,shadowMode:!1})},bb2f:function(e,t,n){var r=n("d039");e.exports=!r((function(){return Object.isExtensible(Object.preventExtensions({}))}))},bf19:function(e,t,n){"use strict";var r=n("23e7");r({target:"URL",proto:!0,enumerable:!0},{toJSON:function(){return URL.prototype.toString.call(this)}})},c550:function(e,t,n){"use strict";n.r(t);var r=n("89d2"),a=n("868a");for(var i in a)"default"!==i&&function(e){n.d(t,e,(function(){return a[e]}))}(i);n("ea77");var o,u=n("f0c5"),s=Object(u["a"])(a["default"],r["b"],r["c"],!1,null,"ad899d52",null,!1,r["a"],o);t["default"]=s.exports},c657:function(e,t,n){var r=n("24fb");t=r(!1),t.push([e.i,"@-webkit-keyframes show-data-v-6b109cce{0%{opacity:0}100%{opacity:1}}@keyframes show-data-v-6b109cce{0%{opacity:0}100%{opacity:1}}uni-video[data-v-6b109cce]{width:%?750?%}\n\n\n\n",""]),e.exports=t},d3f1:function(e,t){e.exports="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAAAXNSR0IArs4c6QAAAgVJREFUaEPtl78rhWEUxz93VizKZsEiP7KxWUhSIkVK2ZTBZLGxWEwyKIuyiCJl8CMpf4DI6scisShSykSn7q2Le+/7PM85z9XV+8znfM/3e77nvM/zZqjwk6lw/qQC/trB1IHUAWUH0hFSNlCd/u8dqAa6gE51q8IAzoBz4K1YeikHaoEToD2stlnWBdADPBdCLCVgBxg2o6EDEi4jvgKugUZdXbPsO6DBV8CnWXkboILTUmqEFoE5m9pqlDVgyteBNuAYqFOX1wE8An3Ala8AiZ8ANnT11dljwFbIZzSXswTMqmmEASwA86VSXW/iI6A3jENw1jYwmpTtKqAZOC3jPtwA3cCDlYBy74PcvPIKSDyuDpRzH2aAlUTm2QBfAZIWcx9WgWlX8hIXIqAKuI2wDzL3LcBHbAGCPwDs+xRyiO0ALh3ivoWEOBBjH8aBTV/yoSOUX8diH2RhZXGDjsaBXMEnxT7I3DcFMVd8hX7Way320HIgVg/cO8QVDbFwQMBlBJY9ifQDB545v8KtBAjwLjDkSEg19/k1LAUIrss+qOc+poAa4CXBBbkI3x2dSgyzdkAKDgJ7RSqbzH1MB3LYk8D6DxHyYyI/KKYnhgM5gtJtWerX7NP40JS54T0Qg5czZkwHnEloAlMBmu5Z5KYOWHRRg5E6oOmeRW7qgEUXNRgV78AXqtw7MU16T6kAAAAASUVORK5CYII="},d967:function(e,t,n){"use strict";function r(){if("undefined"===typeof Reflect||!Reflect.construct)return!1;if(Reflect.construct.sham)return!1;if("function"===typeof Proxy)return!0;try{return Date.prototype.toString.call(Reflect.construct(Date,[],(function(){}))),!0}catch(e){return!1}}n("d3b7"),n("4ae1"),n("25f0"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=r},d9b8:function(e,t,n){"use strict";var r=n("2b52"),a=n.n(r);a.a},db90:function(e,t,n){"use strict";function r(e){if("undefined"!==typeof Symbol&&Symbol.iterator in Object(e))return Array.from(e)}n("a4d3"),n("e01a"),n("d28b"),n("a630"),n("d3b7"),n("3ca3"),n("ddb0"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=r},dbce:function(e,t,n){n("e439"),n("d3b7"),n("3ca3"),n("10d1"),n("ddb0");var r=n("7037");function a(){if("function"!==typeof WeakMap)return null;var e=new WeakMap;return a=function(){return e},e}function i(e){if(e&&e.__esModule)return e;if(null===e||"object"!==r(e)&&"function"!==typeof e)return{default:e};var t=a();if(t&&t.has(e))return t.get(e);var n={},i=Object.defineProperty&&Object.getOwnPropertyDescriptor;for(var o in e)if(Object.prototype.hasOwnProperty.call(e,o)){var u=i?Object.getOwnPropertyDescriptor(e,o):null;u&&(u.get||u.set)?Object.defineProperty(n,o,u):n[o]=e[o]}return n["default"]=e,t&&t.set(e,n),n}e.exports=i},dca8:function(e,t,n){var r=n("23e7"),a=n("bb2f"),i=n("d039"),o=n("861d"),u=n("f183").onFreeze,s=Object.freeze,c=i((function(){s(1)}));r({target:"Object",stat:!0,forced:c,sham:!a},{freeze:function(e){return s&&o(e)?s(u(e)):e}})},e02e:function(e,t){e.exports="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAEAAAABACAYAAACqaXHeAAAAAXNSR0IArs4c6QAABYBJREFUeF7lm11oHFUUx/9ngj6IWtEnHxKqCD6YnVQRKqg09atadjbxRRATsfogionZWcWHFq2iD5ZkNjSiVdCIjb5qdtbE1o+0WMGAWDOb+lQsJM+WVGsVJXPkznTT7WZn5/NuJuzAsg9z7jn3/ubemXPv/V9CC67u7EhvB3V0MriLgU4COgF0gZx/gLEMYImBZXJ+tLTKq8uL5fFjsqtHMgJ09+mdYOwgxi4AOQKujRKHgT8AlJhwBITji9OGAJXolRiA23blr++4goZA2AFgZ6K1vORsDozjq//xxKkjxbNJxEgEQI9WGLLBwwTckkSl/HwwcFoBHVwwxyb8bP3uxwKQyRaeIGAIxNv9Akm5zzTPwESlPPZpVP+RAGzLjdxtM+0F6JGogZMtx7MK8Vu/lMZ/COs3NIBMLv8CMb0N4KqwwSTbX2DiVyql4jth4oQCkMnqHxLh6TABWm3LjI8qZeOZoHEDA1A1/WcAtwd1vMF2Jy3TuCNIHQIBUDWdgzhLm41lGr7t8zVQtXwJIC1tjQtWHzYts5hrZtsUQI82MsRQDgYLlk4rgj28YI575gueADJaoZ/An6ezWeFqxaBHK+bYF41KNQTQncvfqTB9DeC6cKFCW/8N8DEGnSbG756lCftDe768wIpN/OBiqfhTvZ+GAFQtPyM5yVlm4gP0T8ekdXT0r2aNEzNJhZS5mADElHPWMou7fQE46S3xVPyAnh5OdSj02MnpsV+DxEgOAMBMA/Vp87oeoGYLP8rM7RtVojU9QHQCmrfKY3fVxrsMgJjVMVjeW59x1iobNwR58lWbJHuA8Emg4dpZ5BoAMZ9XrqR5mVNaAn+wYBaf3UgAYipt/8vbq+sJawDUrP4a4r9tm7aNGYVK2TC8jNTci7faNt1Yfz+Zl2CNV8Z+q2y87vaIi5eq6d8DuCfM0wlry8Ceiml8XF9ONJxZOUSg3rA+I9qfsEzj3jUAqvbSTYD9W0RnwYuxkrPKo+Y6AJr+GYDHgztKwlK52TJHzzg9QM3pz4HxbhJum/mw2d7ZaKU3o+XnWvj03SoSnrdKxnsuAE0XaWJfWwEApi3T6K8C+BPA1W0G4LxlGtdQ0t/ZTTMEAIghST1aYZDBn0h5+jWfm6j+VU0/A2Br1PLNyhHoSVI1fS+AN2UEQDIAZK5G7aOMph8iIFR2FhhWTADb+ke22quK6AFSLgbeFz3gSwDrpomJRIwJIJPVdxNB1E/WNSMAVAB0S4kQE4Cazb8MogNS6uY6XSQ1p6+AsUVKkJgAejR9koGnpNTNTYbOyQVQV/NUZYJrAGQOgbQDcIaAzJdg+gHMyP0MphxA9TMoLxFKOQAA++SmwikH4KTCbT8ZEg8po+nnoiq5wnyj0/QZFAq0imlscdYDMpp+mICBMI2JYpsyAFMV0xh0AHTn9AGFcThKo8KUSRMAmzC4WDKmXAB9eqdiYylMY6LYpgqAgi4hvKxdFv9OosDR4ZUiAHOWadznZsMXr1ZsjKQGQKONkVZsjaUBgOfWmOgIsjdH0wDAc3P00lCQtz2+4QD8tsednECiQGKjAQQSSAgIsiQyGwsgoERGAHDF0MrRxPXA3FjsxMS9kvcGLyhkP9RITO0tk3NF0bH1+FESpqTLMPGQl4i6qVByM4ij/WD5iacDSGU3lUi6noevaNoXgPtSbGOx9Fp+sKlE0/4i6Wq7AvWAqvFmEE/7iaPrx0goAO7iiSOinmyBjtjv/VZ/f4VBe7xE0V7OQgNwF1CEmBpvSNYThwDAszbh1UZiaD8nkQBUnbbtsbl6qm17cLIWRM3R2QckCi5PgPFN6o7O1vcIR3hJ9sNwD0/fH0OBdh7AtxCHp1n5Sggb/cZ02Pux3gFBg6X5+Pz/8iTTn67wonEAAAAASUVORK5CYII="},ea77:function(e,t,n){"use strict";var r=n("ba9a"),a=n.n(r);a.a},ebd1:function(e,t,n){"use strict";var r=n("4ea4");n("99af"),n("4de4"),n("a630"),n("d81d"),n("4ec9"),n("d3b7"),n("6062"),n("3ca3"),n("ddb0"),Object.defineProperty(t,"__esModule",{value:!0}),t.Provider=t.ComponentContainer=t.Component=void 0;var a=r(n("2909"));n("96cf");var i=r(n("1da1")),o=r(n("3835")),u=r(n("b85c")),s=r(n("d4ec")),c=r(n("bee2")),l=n("0ab9"),d=function(){function e(t,n,r){(0,s.default)(this,e),this.name=t,this.instanceFactory=n,this.type=r,this.multipleInstances=!1,this.serviceProps={},this.instantiationMode="LAZY",this.onInstanceCreated=null}return(0,c.default)(e,[{key:"setInstantiationMode",value:function(e){return this.instantiationMode=e,this}},{key:"setMultipleInstances",value:function(e){return this.multipleInstances=e,this}},{key:"setServiceProps",value:function(e){return this.serviceProps=e,this}},{key:"setInstanceCreatedCallback",value:function(e){return this.onInstanceCreated=e,this}}]),e}();
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
t.Component=d;var f="[DEFAULT]",h=function(){function e(t,n){(0,s.default)(this,e),this.name=t,this.container=n,this.component=null,this.instances=new Map,this.instancesDeferred=new Map,this.instancesOptions=new Map,this.onInitCallbacks=new Map}return(0,c.default)(e,[{key:"get",value:function(e){var t=this.normalizeInstanceIdentifier(e);if(!this.instancesDeferred.has(t)){var n=new l.Deferred;if(this.instancesDeferred.set(t,n),this.isInitialized(t)||this.shouldAutoInitialize())try{var r=this.getOrInitializeService({instanceIdentifier:t});r&&n.resolve(r)}catch(a){}}return this.instancesDeferred.get(t).promise}},{key:"getImmediate",value:function(e){var t,n=this.normalizeInstanceIdentifier(null===e||void 0===e?void 0:e.identifier),r=null!==(t=null===e||void 0===e?void 0:e.optional)&&void 0!==t&&t;if(!this.isInitialized(n)&&!this.shouldAutoInitialize()){if(r)return null;throw Error("Service ".concat(this.name," is not available"))}try{return this.getOrInitializeService({instanceIdentifier:n})}catch(a){if(r)return null;throw a}}},{key:"getComponent",value:function(){return this.component}},{key:"setComponent",value:function(e){if(e.name!==this.name)throw Error("Mismatching Component ".concat(e.name," for Provider ").concat(this.name,"."));if(this.component)throw Error("Component for ".concat(this.name," has already been provided"));if(this.component=e,this.shouldAutoInitialize()){if(m(e))try{this.getOrInitializeService({instanceIdentifier:f})}catch(l){}var t,n=(0,u.default)(this.instancesDeferred.entries());try{for(n.s();!(t=n.n()).done;){var r=(0,o.default)(t.value,2),a=r[0],i=r[1],s=this.normalizeInstanceIdentifier(a);try{var c=this.getOrInitializeService({instanceIdentifier:s});i.resolve(c)}catch(l){}}}catch(d){n.e(d)}finally{n.f()}}}},{key:"clearInstance",value:function(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:f;this.instancesDeferred.delete(e),this.instancesOptions.delete(e),this.instances.delete(e)}},{key:"delete",value:function(){var e=(0,i.default)(regeneratorRuntime.mark((function e(){var t;return regeneratorRuntime.wrap((function(e){while(1)switch(e.prev=e.next){case 0:return t=Array.from(this.instances.values()),e.next=3,Promise.all([].concat((0,a.default)(t.filter((function(e){return"INTERNAL"in e})).map((function(e){return e.INTERNAL.delete()}))),(0,a.default)(t.filter((function(e){return"_delete"in e})).map((function(e){return e._delete()})))));case 3:case"end":return e.stop()}}),e,this)})));function t(){return e.apply(this,arguments)}return t}()},{key:"isComponentSet",value:function(){return null!=this.component}},{key:"isInitialized",value:function(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:f;return this.instances.has(e)}},{key:"getOptions",value:function(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:f;return this.instancesOptions.get(e)||{}}},{key:"initialize",value:function(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:{},t=e.options,n=void 0===t?{}:t,r=this.normalizeInstanceIdentifier(e.instanceIdentifier);if(this.isInitialized(r))throw Error("".concat(this.name,"(").concat(r,") has already been initialized"));if(!this.isComponentSet())throw Error("Component ".concat(this.name," has not been registered yet"));var a,i=this.getOrInitializeService({instanceIdentifier:r,options:n}),s=(0,u.default)(this.instancesDeferred.entries());try{for(s.s();!(a=s.n()).done;){var c=(0,o.default)(a.value,2),l=c[0],d=c[1],f=this.normalizeInstanceIdentifier(l);r===f&&d.resolve(i)}}catch(h){s.e(h)}finally{s.f()}return i}},{key:"onInit",value:function(e,t){var n,r=this.normalizeInstanceIdentifier(t),a=null!==(n=this.onInitCallbacks.get(r))&&void 0!==n?n:new Set;a.add(e),this.onInitCallbacks.set(r,a);var i=this.instances.get(r);return i&&e(i,r),function(){a.delete(e)}}},{key:"invokeOnInitCallbacks",value:function(e,t){var n=this.onInitCallbacks.get(t);if(n){var r,a=(0,u.default)(n);try{for(a.s();!(r=a.n()).done;){var i=r.value;try{i(e,t)}catch(o){}}}catch(s){a.e(s)}finally{a.f()}}}},{key:"getOrInitializeService",value:function(e){var t=e.instanceIdentifier,n=e.options,r=void 0===n?{}:n,a=this.instances.get(t);if(!a&&this.component&&(a=this.component.instanceFactory(this.container,{instanceIdentifier:p(t),options:r}),this.instances.set(t,a),this.instancesOptions.set(t,r),this.invokeOnInitCallbacks(a,t),this.component.onInstanceCreated))try{this.component.onInstanceCreated(this.container,t,a)}catch(i){}return a||null}},{key:"normalizeInstanceIdentifier",value:function(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:f;return this.component?this.component.multipleInstances?e:f:e}},{key:"shouldAutoInitialize",value:function(){return!!this.component&&"EXPLICIT"!==this.component.instantiationMode}}]),e}();
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function p(e){return e===f?void 0:e}function m(e){return"EAGER"===e.instantiationMode}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */t.Provider=h;var v=function(){function e(t){(0,s.default)(this,e),this.name=t,this.providers=new Map}return(0,c.default)(e,[{key:"addComponent",value:function(e){var t=this.getProvider(e.name);if(t.isComponentSet())throw new Error("Component ".concat(e.name," has already been registered with ").concat(this.name));t.setComponent(e)}},{key:"addOrOverwriteComponent",value:function(e){var t=this.getProvider(e.name);t.isComponentSet()&&this.providers.delete(e.name),this.addComponent(e)}},{key:"getProvider",value:function(e){if(this.providers.has(e))return this.providers.get(e);var t=new h(e,this);return this.providers.set(e,t),t}},{key:"getProviders",value:function(){return Array.from(this.providers.values())}}]),e}();t.ComponentContainer=v},ef55:function(e,t,n){"use strict";var r=n("4ea4"),a=n("dbce");n("c975"),n("d81d"),n("b64b"),n("d3b7"),n("ac1f"),n("5319"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=void 0;var i,o=r(n("ade3")),u=r(n("d4ec")),s=r(n("bee2")),c=n("0ab9"),l=n("ebd1"),d=a(n("4980")),f=n("7646"),h=function(){function e(t,n){var r=this;(0,u.default)(this,e),this._delegate=t,this.firebase=n,(0,d._addComponent)(t,new l.Component("app-compat",(function(){return r}),"PUBLIC")),this.container=t.container}return(0,s.default)(e,[{key:"delete",value:function(){var e=this;return new Promise((function(t){e._delegate.checkDestroyed(),t()})).then((function(){return e.firebase.INTERNAL.removeApp(e.name),(0,d.deleteApp)(e._delegate)}))}},{key:"_getService",value:function(e){var t,n=arguments.length>1&&void 0!==arguments[1]?arguments[1]:d._DEFAULT_ENTRY_NAME;this._delegate.checkDestroyed();var r=this._delegate.container.getProvider(e);return r.isInitialized()||"EXPLICIT"!==(null===(t=r.getComponent())||void 0===t?void 0:t.instantiationMode)||r.initialize(),r.getImmediate({identifier:n})}},{key:"_removeServiceInstance",value:function(e){var t=arguments.length>1&&void 0!==arguments[1]?arguments[1]:d._DEFAULT_ENTRY_NAME;this._delegate.container.getProvider(e).clearInstance(t)}},{key:"_addComponent",value:function(e){(0,d._addComponent)(this._delegate,e)}},{key:"_addOrOverwriteComponent",value:function(e){(0,d._addOrOverwriteComponent)(this._delegate,e)}},{key:"toJSON",value:function(){return{name:this.name,automaticDataCollectionEnabled:this.automaticDataCollectionEnabled,options:this.options}}},{key:"automaticDataCollectionEnabled",get:function(){return this._delegate.automaticDataCollectionEnabled},set:function(e){this._delegate.automaticDataCollectionEnabled=e}},{key:"name",get:function(){return this._delegate.name}},{key:"options",get:function(){return this._delegate.options}}]),e}(),p=(i={},(0,o.default)(i,"no-app","No Firebase App '{$appName}' has been created - call Firebase App.initializeApp()"),(0,o.default)(i,"invalid-app-argument","firebase.{$appName}() takes either no argument or a Firebase App instance."),i),m=new c.ErrorFactory("app-compat","Firebase",p);
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function v(e){var t={},n={__esModule:!0,initializeApp:i,app:a,registerVersion:d.registerVersion,setLogLevel:d.setLogLevel,onLog:d.onLog,apps:null,SDK_VERSION:d.SDK_VERSION,INTERNAL:{registerComponent:u,removeApp:r,useAsService:s,modularAPIs:d}};function r(e){delete t[e]}function a(e){if(e=e||d._DEFAULT_ENTRY_NAME,!(0,c.contains)(t,e))throw m.create("no-app",{appName:e});return t[e]}function i(r){var a=arguments.length>1&&void 0!==arguments[1]?arguments[1]:{},i=d.initializeApp(r,a);if((0,c.contains)(t,i.name))return t[i.name];var o=new e(i,n);return t[i.name]=o,o}function o(){return Object.keys(t).map((function(e){return t[e]}))}function u(t){var r=t.name,i=r.replace("-compat","");if(d._registerComponent(t)&&"PUBLIC"===t.type){var o=function(){var e=arguments.length>0&&void 0!==arguments[0]?arguments[0]:a();if("function"!==typeof e[i])throw m.create("invalid-app-argument",{appName:r});return e[i]()};void 0!==t.serviceProps&&(0,c.deepExtend)(o,t.serviceProps),n[i]=o,e.prototype[i]=function(){for(var e=this._getService.bind(this,r),n=arguments.length,a=new Array(n),i=0;i<n;i++)a[i]=arguments[i];return e.apply(this,t.multipleInstances?a:[])}}return"PUBLIC"===t.type?n[i]:null}function s(e,t){if("serverAuth"===t)return null;var n=t;return n}return n["default"]=n,Object.defineProperty(n,"apps",{get:o}),a["App"]=e,n}
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */function g(){var e=v(h);function t(t){(0,c.deepExtend)(e,t)}return e.INTERNAL=Object.assign(Object.assign({},e.INTERNAL),{createFirebaseNamespace:g,extendNamespace:t,createSubscribe:c.createSubscribe,ErrorFactory:c.ErrorFactory,deepExtend:c.deepExtend}),e}var _=g(),y=new f.Logger("@firebase/app-compat"),b="@firebase/app-compat",w="0.1.29";
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
/**
 * @license
 * Copyright 2019 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */
function k(e){(0,d.registerVersion)(b,w,e)}
/**
 * @license
 * Copyright 2020 Google LLC
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */if((0,c.isBrowser)()&&void 0!==self.firebase){y.warn("\n    Warning: Firebase is already defined in the global scope. Please make sure\n    Firebase library is only loaded once.\n  ");var I=self.firebase.SDK_VERSION;I&&I.indexOf("LITE")>=0&&y.warn("\n    Warning: You are trying to load Firebase while using Firebase Performance standalone script.\n    You should load Firebase Performance with this instance of Firebase to avoid loading duplicate code.\n    ")}var x=_;t.default=x,k()},f183:function(e,t,n){var r=n("d012"),a=n("861d"),i=n("5135"),o=n("9bf2").f,u=n("90e3"),s=n("bb2f"),c=u("meta"),l=0,d=Object.isExtensible||function(){return!0},f=function(e){o(e,c,{value:{objectID:"O"+ ++l,weakData:{}}})},h=function(e,t){if(!a(e))return"symbol"==typeof e?e:("string"==typeof e?"S":"P")+e;if(!i(e,c)){if(!d(e))return"F";if(!t)return"E";f(e)}return e[c].objectID},p=function(e,t){if(!i(e,c)){if(!d(e))return!0;if(!t)return!1;f(e)}return e[c].weakData},m=function(e){return s&&v.REQUIRED&&d(e)&&!i(e,c)&&f(e),e},v=e.exports={REQUIRED:!1,fastKey:h,getWeakData:p,onFreeze:m};r[c]=!0},f18b:function(e,t,n){"use strict";var r;n.d(t,"b",(function(){return a})),n.d(t,"c",(function(){return i})),n.d(t,"a",(function(){return r}));var a=function(){var e=this,t=e.$createElement,n=e._self._c||t;return n("v-uni-view",[e.nodes.length?e._e():e._t("default"),n("v-uni-view",{style:e.showAm+(e.selectable?";user-select:text;-webkit-user-select:text":""),attrs:{id:"top",animation:e.scaleAm},on:{touchstart:function(t){arguments[0]=t=e.$handleEvent(t),e._touchstart.apply(void 0,arguments)},touchmove:function(t){arguments[0]=t=e.$handleEvent(t),e._touchmove.apply(void 0,arguments)},click:function(t){arguments[0]=t=e.$handleEvent(t),e._tap.apply(void 0,arguments)}}},[n("div",{attrs:{id:"rtf"+e.uid}})])],2)},i=[]},f4b3:function(e,t,n){"use strict";var r=n("23e7"),a=n("d039"),i=n("7b0b"),o=n("c04e"),u=a((function(){return null!==new Date(NaN).toJSON()||1!==Date.prototype.toJSON.call({toISOString:function(){return 1}})}));r({target:"Date",proto:!0,forced:u},{toJSON:function(e){var t=i(this),n=o(t);return"number"!=typeof n||isFinite(n)?t.toISOString():null}})},fa955:function(e,t,n){"use strict";function r(e){return-1!==Function.toString.call(e).indexOf("[native code]")}n("c975"),n("d3b7"),n("25f0"),Object.defineProperty(t,"__esModule",{value:!0}),t.default=r},ff97:function(e,t,n){n("fb6a"),n("f4b3"),n("a9e3"),n("d3b7"),n("ac1f"),n("25f0"),n("466d"),n("5319"),n("1276"),n("bf19"),function(t,n){e.exports=n()}(0,(function(){"use strict";var e="millisecond",t="second",n="minute",r="hour",a="day",i="week",o="month",u="quarter",s="year",c=/^(\d{4})-?(\d{1,2})-?(\d{0,2})[^0-9]*(\d{1,2})?:?(\d{1,2})?:?(\d{1,2})?.?(\d{1,3})?$/,l=/\[([^\]]+)]|Y{2,4}|M{1,4}|D{1,2}|d{1,4}|H{1,2}|h{1,2}|a|A|m{1,2}|s{1,2}|Z{1,2}|SSS/g,d=function(e,t,n){var r=String(e);return!r||r.length>=t?e:""+Array(t+1-r.length).join(n)+e},f={s:d,z:function(e){var t=-e.utcOffset(),n=Math.abs(t),r=Math.floor(n/60),a=n%60;return(t<=0?"+":"-")+d(r,2,"0")+":"+d(a,2,"0")},m:function(e,t){var n=12*(t.year()-e.year())+(t.month()-e.month()),r=e.clone().add(n,o),a=t-r<0,i=e.clone().add(n+(a?-1:1),o);return Number(-(n+(t-r)/(a?r-i:i-r))||0)},a:function(e){return e<0?Math.ceil(e)||0:Math.floor(e)},p:function(c){return{M:o,y:s,w:i,d:a,D:"date",h:r,m:n,s:t,ms:e,Q:u}[c]||String(c||"").toLowerCase().replace(/s$/,"")},u:function(e){return void 0===e}},h={name:"en",weekdays:"Sunday_Monday_Tuesday_Wednesday_Thursday_Friday_Saturday".split("_"),months:"January_February_March_April_May_June_July_August_September_October_November_December".split("_")},p="en",m={};m[p]=h;var v=function(e){return e instanceof b},g=function(e,t,n){var r;if(!e)return p;if("string"==typeof e)m[e]&&(r=e),t&&(m[e]=t,r=e);else{var a=e.name;m[a]=e,r=a}return!n&&r&&(p=r),r||!n&&p},_=function(e,t){if(v(e))return e.clone();var n="object"==typeof t?t:{};return n.date=e,n.args=arguments,new b(n)},y=f;y.l=g,y.i=v,y.w=function(e,t){return _(e,{locale:t.$L,utc:t.$u,$offset:t.$offset})};var b=function(){function d(e){this.$L=this.$L||g(e.locale,null,!0),this.parse(e)}var f=d.prototype;return f.parse=function(e){this.$d=function(e){var t=e.date,n=e.utc;if(null===t)return new Date(NaN);if(y.u(t))return new Date;if(t instanceof Date)return new Date(t);if("string"==typeof t&&!/Z$/i.test(t)){var r=t.match(c);if(r)return n?new Date(Date.UTC(r[1],r[2]-1,r[3]||1,r[4]||0,r[5]||0,r[6]||0,r[7]||0)):new Date(r[1],r[2]-1,r[3]||1,r[4]||0,r[5]||0,r[6]||0,r[7]||0)}return new Date(t)}(e),this.init()},f.init=function(){var e=this.$d;this.$y=e.getFullYear(),this.$M=e.getMonth(),this.$D=e.getDate(),this.$W=e.getDay(),this.$H=e.getHours(),this.$m=e.getMinutes(),this.$s=e.getSeconds(),this.$ms=e.getMilliseconds()},f.$utils=function(){return y},f.isValid=function(){return!("Invalid Date"===this.$d.toString())},f.isSame=function(e,t){var n=_(e);return this.startOf(t)<=n&&n<=this.endOf(t)},f.isAfter=function(e,t){return _(e)<this.startOf(t)},f.isBefore=function(e,t){return this.endOf(t)<_(e)},f.$g=function(e,t,n){return y.u(e)?this[t]:this.set(n,e)},f.year=function(e){return this.$g(e,"$y",s)},f.month=function(e){return this.$g(e,"$M",o)},f.day=function(e){return this.$g(e,"$W",a)},f.date=function(e){return this.$g(e,"$D","date")},f.hour=function(e){return this.$g(e,"$H",r)},f.minute=function(e){return this.$g(e,"$m",n)},f.second=function(e){return this.$g(e,"$s",t)},f.millisecond=function(t){return this.$g(t,"$ms",e)},f.unix=function(){return Math.floor(this.valueOf()/1e3)},f.valueOf=function(){return this.$d.getTime()},f.startOf=function(e,u){var c=this,l=!!y.u(u)||u,d=y.p(e),f=function(e,t){var n=y.w(c.$u?Date.UTC(c.$y,t,e):new Date(c.$y,t,e),c);return l?n:n.endOf(a)},h=function(e,t){return y.w(c.toDate()[e].apply(c.toDate("s"),(l?[0,0,0,0]:[23,59,59,999]).slice(t)),c)},p=this.$W,m=this.$M,v=this.$D,g="set"+(this.$u?"UTC":"");switch(d){case s:return l?f(1,0):f(31,11);case o:return l?f(1,m):f(0,m+1);case i:var _=this.$locale().weekStart||0,b=(p<_?p+7:p)-_;return f(l?v-b:v+(6-b),m);case a:case"date":return h(g+"Hours",0);case r:return h(g+"Minutes",1);case n:return h(g+"Seconds",2);case t:return h(g+"Milliseconds",3);default:return this.clone()}},f.endOf=function(e){return this.startOf(e,!1)},f.$set=function(i,u){var c,l=y.p(i),d="set"+(this.$u?"UTC":""),f=(c={},c[a]=d+"Date",c.date=d+"Date",c[o]=d+"Month",c[s]=d+"FullYear",c[r]=d+"Hours",c[n]=d+"Minutes",c[t]=d+"Seconds",c[e]=d+"Milliseconds",c)[l],h=l===a?this.$D+(u-this.$W):u;if(l===o||l===s){var p=this.clone().set("date",1);p.$d[f](h),p.init(),this.$d=p.set("date",Math.min(this.$D,p.daysInMonth())).toDate()}else f&&this.$d[f](h);return this.init(),this},f.set=function(e,t){return this.clone().$set(e,t)},f.get=function(e){return this[y.p(e)]()},f.add=function(e,u){var c,l=this;e=Number(e);var d=y.p(u),f=function(t){var n=_(l);return y.w(n.date(n.date()+Math.round(t*e)),l)};if(d===o)return this.set(o,this.$M+e);if(d===s)return this.set(s,this.$y+e);if(d===a)return f(1);if(d===i)return f(7);var h=(c={},c[n]=6e4,c[r]=36e5,c[t]=1e3,c)[d]||1,p=this.$d.getTime()+e*h;return y.w(p,this)},f.subtract=function(e,t){return this.add(-1*e,t)},f.format=function(e){var t=this;if(!this.isValid())return"Invalid Date";var n=e||"YYYY-MM-DDTHH:mm:ssZ",r=y.z(this),a=this.$locale(),i=this.$H,o=this.$m,u=this.$M,s=a.weekdays,c=a.months,d=function(e,r,a,i){return e&&(e[r]||e(t,n))||a[r].substr(0,i)},f=function(e){return y.s(i%12||12,e,"0")},h=a.meridiem||function(e,t,n){var r=e<12?"AM":"PM";return n?r.toLowerCase():r},p={YY:String(this.$y).slice(-2),YYYY:this.$y,M:u+1,MM:y.s(u+1,2,"0"),MMM:d(a.monthsShort,u,c,3),MMMM:c[u]||c(this,n),D:this.$D,DD:y.s(this.$D,2,"0"),d:String(this.$W),dd:d(a.weekdaysMin,this.$W,s,2),ddd:d(a.weekdaysShort,this.$W,s,3),dddd:s[this.$W],H:String(i),HH:y.s(i,2,"0"),h:f(1),hh:f(2),a:h(i,o,!0),A:h(i,o,!1),m:String(o),mm:y.s(o,2,"0"),s:String(this.$s),ss:y.s(this.$s,2,"0"),SSS:y.s(this.$ms,3,"0"),Z:r};return n.replace(l,(function(e,t){return t||p[e]||r.replace(":","")}))},f.utcOffset=function(){return 15*-Math.round(this.$d.getTimezoneOffset()/15)},f.diff=function(e,c,l){var d,f=y.p(c),h=_(e),p=6e4*(h.utcOffset()-this.utcOffset()),m=this-h,v=y.m(this,h);return v=(d={},d[s]=v/12,d[o]=v,d[u]=v/3,d[i]=(m-p)/6048e5,d[a]=(m-p)/864e5,d[r]=m/36e5,d[n]=m/6e4,d[t]=m/1e3,d)[f]||m,l?v:y.a(v)},f.daysInMonth=function(){return this.endOf(o).$D},f.$locale=function(){return m[this.$L]},f.locale=function(e,t){if(!e)return this.$L;var n=this.clone(),r=g(e,t,!0);return r&&(n.$L=r),n},f.clone=function(){return y.w(this.$d,this)},f.toDate=function(){return new Date(this.valueOf())},f.toJSON=function(){return this.isValid()?this.toISOString():null},f.toISOString=function(){return this.$d.toISOString()},f.toString=function(){return this.$d.toUTCString()},d}();return _.prototype=b.prototype,_.extend=function(e,t){return e(t,b,_),_},_.locale=g,_.isDayjs=v,_.unix=function(e){return _(1e3*e)},_.en=m[p],_.Ls=m,_}))}}]);