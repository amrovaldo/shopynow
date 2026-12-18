const fs = require('node:fs');
const audit = (p,s)=>{const errors=[];if(s.liveOrdersEnabled!==false)errors.push("Live orders must remain disabled");const ids=p.map(x=>x.id), rows=s.products.map(x=>x.productId);if(new Set(ids).size!==ids.length||new Set(rows).size!==rows.length||ids.length!==rows.length||ids.some(id=>!rows.includes(id)))errors.push("Catalog mapping mismatch");for(const x of p){if(!Number.isFinite(x.price)||x.price<=0||!x.image||!x.descriptions?.ar||!x.descriptions?.en)errors.push("Invalid product "+x.id)}return {errors,products:p.length,unverified:s.products.filter(x=>!x.supplierId||!x.supplierSku||!x.verifiedAt||!Number.isInteger(x.stock)||x.stock<0||!Number.isFinite(x.unitCost)||x.unitCost<0||!x.currency||x.shippingQuote==null).length}};
const result = audit(JSON.parse(fs.readFileSync('products.json','utf8')),JSON.parse(fs.readFileSync('supplier-readiness.json','utf8')));
console.log(JSON.stringify(result,null,2));
if(result.errors.length) process.exitCode=1;
