import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {distanceKm,compareKey,formatPrice} from '../../resources/js/Components/Marketplace/comparison.mjs';
test('distance handles missing coordinates without treating them as zero',()=>{
 for(const value of ['',null,undefined,'not-a-number'])assert.equal(distanceKm(value,124,12,124),null);
 assert.equal(distanceKm(95,124,12,124),null);
 assert.equal(distanceKm(0,0,0,0),0);
 assert.ok(Math.abs(distanceKm(0,0,0,1)-111.195)<.01);
});
test('comparison distinguishes services and preserves zero prices',()=>{
 assert.notEqual(compareKey({service:'spaces',id:'1'}),compareKey({service:'haul',id:'1'}));
 assert.match(formatPrice(0),/0/);
 assert.match(formatPrice(1250),/1,250/);
});
test('comparison keeps its row labels visible and restores focus after removal',async()=>{
 const [component,styles]=await Promise.all([
  readFile(new URL('../../resources/js/Components/Marketplace/CompareListings.vue',import.meta.url),'utf8'),
  readFile(new URL('../../resources/css/map-explorer.css',import.meta.url),'utf8'),
 ]);
 assert.match(component,/class="comparison-cards"/);
 assert.match(styles,/\.price-comparison \.comparison-scroll-hint,\.comparison-desktop\{display:none\}/);
 assert.match(component,/@keydown\.esc\.stop\.prevent="dialog\.close\(\)"/);
 assert.match(component,/emit\('remove', item\);[\s\S]*?await nextTick\(\);[\s\S]*?tableRegion\.value \|\| closeButton\.value/);
 assert.match(styles,/th\[scope=row\][^{]+\{position:sticky;left:0/);
});
