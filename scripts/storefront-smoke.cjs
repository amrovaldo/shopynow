// Dependency-free smoke test for the storefront client code. Not a visual browser test.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const html = fs.readFileSync('index.html', 'utf8');
const products = JSON.parse(fs.readFileSync('products.json', 'utf8'));
const code = html.match(/<script>\s*([\s\S]*?)<\/script>/)[1];
class Element {
  constructor(tag='div') {
    this.tagName=tag;this.children=[];this.hidden=false;this.textContent='';this.value='';this.events={};this.attributes={};this.style={};
    const classes=new Set();this.classList={toggle(k,on){on?classes.add(k):classes.delete(k)},contains(k){return classes.has(k)}};
  }
  append(...nodes){this.children.push(...nodes);if(this.tagName==='select'&&!this.value&&nodes[0])this.value=nodes[0].value;}
  replaceChildren(...nodes){this.children=[...nodes];}
  setAttribute(k,v){this.attributes[k]=v;}
  addEventListener(k,f){this.events[k]=f;}
  querySelectorAll(){return [];}
  focus(){}
  remove(){}
}
const settle=()=>new Promise(r=>setImmediate(r));
async function boot(storage=new Map(), fail=false) {
  const elements=new Map(), hero=new Element(), welcome=new Element();
  const doc={documentElement:new Element(),getElementById(id){if(!elements.has(id))elements.set(id,new Element());return elements.get(id)},querySelector(q){return q==='.hero'?hero:welcome},querySelectorAll(){return []},createElement(tag){return new Element(tag)},addEventListener(type,fn){if(type==='DOMContentLoaded')this.start=fn}};
  const location=new URL('https://example.test/');
  const w={location,history:{pushState(_a,_b,url){location.href=url.href}},addEventListener(){}};
  const context={document:doc,window:w,URL,URLSearchParams,navigator:{language:'en-US'},localStorage:{getItem:k=>storage.get(k)??null,setItem:(k,v)=>storage.set(k,v)},console:{error(){}},Intl,fetch:async()=>({ok:!fail,json:async()=>products})};
  vm.runInNewContext(code,context);doc.start();await settle();
  return {doc,storage,get:id=>doc.getElementById(id),recover:()=>{fail=false}};
}
(async()=>{
  const page=await boot();
  const grid=page.get('products-grid');
  assert.equal(grid.children.length,43,'all catalog items render');
  const first=grid.children[0],info=first.children[1],buy=info.children.at(-1);
  assert.equal(info.children[0].textContent,'Adjustable pet collar');
  buy.events.click();
  assert.equal(page.get('cart-bar').hidden,false);
  assert.match(page.get('cart-summary').textContent,/Cart \(1\)/);
  page.get('cart-toggle').onclick();
  const details=page.get('cart-details');
  const outcome=details.children.find(x=>x.tagName==='select');
  const demo=details.children.find(x=>x.tagName==='button');
  const result=details.children.at(-1);
  demo.onclick();assert.match(result.textContent,/no payment or order submitted/i);
  outcome.value='declined';demo.onclick();assert.match(result.textContent,/no money charged/i);
  const country=page.get('country-picker');country.value='KW';country.events.change();
  assert.match(page.get('cart-summary').textContent,/KWD/);
  const persisted=await boot(page.storage);assert.match(persisted.get('cart-summary').textContent,/Cart \(1\)/);
  const search=page.get('catalog-search');search.value='rope';search.events.input();
  assert.ok(grid.children.length>0&&grid.children.length<43);
  search.value='';search.events.input();
  const filters=page.get('category-filters');
  filters.children.find(x=>x.textContent==='Feeding').onclick();
  assert.equal(grid.children.length,2);
  filters.children.find(x=>x.textContent==='All').onclick();
  const lang=page.get('language-picker');lang.value='fr';lang.events.change();
  assert.equal(page.doc.documentElement.lang,'fr');
  assert.equal(grid.children[0].children[1].children[0].textContent,'Collier réglable pour chien');
  const failure=await boot(new Map(),true);
  assert.match(failure.get('products-grid').children[0].children[0].textContent,/could not load/i);
  failure.recover();failure.get('products-grid').children[0].children[1].onclick();await settle();
  assert.equal(failure.get('products-grid').children.length,43);
  assert.ok(products.every(p=>['en','fr','es','de'].every(l=>p.translations?.[l])));
  console.log('Storefront smoke tests passed: catalog, search, filters, cart, payment simulation, market, language, retry.');
})().catch(err=>{console.error(err);process.exitCode=1});
