#!/bin/bash
# usage: build.sh  — builds out_d (desktop) and out_m (mobile) from css/ and cssm/
cd /tmp/purge
rm -rf in_d in_m out_d out_m; mkdir -p in_d in_m out_d out_m
cp css/*.css in_d/; cp cssm/*.css in_m/
node - <<'J'
const postcss=require('postcss');const fs=require('fs');
for(const d of ['in_d','in_m']){for(const f of fs.readdirSync(d)){const root=postcss.parse(fs.readFileSync(d+'/'+f,'utf8'));
root.walkRules(r=>{if(/:is\(|:where\(|:has\(/.test(r.selector))r.before(postcss.comment({text:'purgecss ignore'}))});fs.writeFileSync(d+'/'+f,root.toString())}}
J
for v in d m; do
cat > pcb_$v.js <<J
module.exports={content:['html/*.html','js_all/*.js','tpl_fe/*.php','/home/user/stland-site/wp-content/plugins/stland-home/assets/**/*.js','/home/user/stland-site/wp-content/plugins/stland-home/includes/*.php'],
css:['in_$v/*.css'],output:'out_$v/',fontFace:false,keyframes:false,variables:false,
extractors:[{extractor:c=>(c.match(/[A-Za-z0-9_\-:\/\\\\.%\[\]!@]+/g)||[]),extensions:['html','js','php']}],
safelist:{standard:['html','body','rtl','ltr','nav-up','nav-down','instock','outofstock','onsale','woocommerce-message','woocommerce-error','woocommerce-info',/^modal/,/^show/,/^active/,/^open/,/^opened/,/^is-/,/^has-/,/^swal2/,/^slick/,/^swiper/,/^flickity/,/^noUi/,/^select2/,/^tippy/,/^lenis/,/^loading/,/^collapsing/,/^collapse/,/^fade/,/^in\$/,/^disabled/,/^selected/,/^current/,/^visible/,/^sticky/,/^scrolled/,/^tooltip/,/^popover/,/^dropdown/,/^offcanvas/,/^carousel/,/^toast/,/^was-validated/,/^invalid/,/^valid/,/^checked/,/^added/,/^processing/,/^blockUI/,/^pswp/],
deep:[/modal/,/swal2/,/dropdown/,/offcanvas/,/collapse/],greedy:[/data-/]}};
J
node_modules/.bin/purgecss --config pcb_$v.js 2>&1 | tail -1
done
ls -la out_d out_m | awk '{print $5,$9}'
