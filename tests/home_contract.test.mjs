import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=(p)=>readFileSync(new URL('../'+p,import.meta.url),'utf8');
const html=read('index.html');
const css=read('inyou-home.css');
const app=read('app.js');
const hero=read('hero-carousel.js');
test('home compacta con navegación, beneficios, categorías, catálogo y campañas en orden',()=>{
  let prev=-1;
  for(const marker of ['class="site-header"','class="hero"','class="benefit-strip"','class="category-section','id="destacados"','class="campaign-section','id="colecciones"']){
    const next=html.indexOf(marker);assert.ok(next>prev,marker);prev=next;
  }
  for(const id of ['openMenu','openSearch','openFavorites','openCart','productGrid','sizeFilter','colorFilter','catalogViewAll','catalogHome','checkout','whatsappFloat']){
    assert.equal((html.match(new RegExp('id="'+id+'"','g'))||[]).length,1,id);
  }
  assert.doesNotMatch(html,/class="category-strip"|class="mobile-search-row"/);
});
test('novedades limitadas sin inventar productos y catálogo completo accesible',()=>{
  assert.match(app,/catalogExpanded\?filtered:filtered\.slice\(0,5\)/);
  assert.match(app,/function resetFilters\(\)\{clearFilters\(\);catalogExpanded=true/);
  assert.match(app,/function returnHome\(\)\{clearFilters\(\);catalogExpanded=false/);
  assert.match(app,/config\.storeReady&&config\.whatsappEnabled/);
  assert.match(css,/repeat\(5,minmax\(0,1fr\)\)/);
  assert.match(css,/grid-auto-columns:calc\(\(100% - 10px\)\/2\)/);
  assert.match(css,/\.visual-variant-picker,\.product-controls/);
});
test('conserva slots administrables y proporciones de carrusel sin cambiar la API',()=>{
  for(const cls of ['shortcut-women','shortcut-men','shortcut-unisex','shortcut-cap','collection-floral','collection-essential','collection-faith','collection-moments','season-photo','look-one','look-two','brand-visual'])assert.ok(html.includes(cls),cls);
  assert.match(hero,/--home-hero-ratio/);
  assert.match(hero,/\.slice\(0,6\)/);
  assert.match(hero,/const DELAY=5000/);
  assert.match(css,/750 \/ 507/);
});
