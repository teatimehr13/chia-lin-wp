/**
 * 點陣台灣產生器：world-atlas 1:10m 國界 → 台灣本島輪廓 → 細點圖樣裁成台灣形狀 → 靜態 SVG。
 * 用法：npm install && npm run build
 * 產出 chia-lin/assets/images/taiwan-dots.svg，並印出據點在同一座標系的位置
 * （對應 src/blocks/about/render.php、edit.js 的連線座標與 home.css 的標籤位置）。
 *
 * 座標系固定（viewBox -1 -1 37.47 72，1 單位 = 原 50m 輪廓南北範圍的 1/70），
 * 換輪廓精度或點的疏密都不會移動據點。
 */
import fs from 'fs';
import { feature } from 'topojson-client';

const DOT_GAP = 0.5; // 點距（座標單位）；越小越密
const DOT_RADIUS = 0.11; // 點半徑；與點距約 1:4.5，看起來是一片材質而非一顆顆圓點
const COLOR = '#1e2a38'; // theme.json heading（以 CSS 透明度調成冷灰）
const OUT = new URL('../../chia-lin/assets/images/taiwan-dots.svg', import.meta.url);

// 固定座標系（原 50m 台灣本島外框，70 列）
const LNG_MIN = 120.07380073800738;
const LAT_MAX = 25.276837341654684;
const LAT_MIN = 21.924614672396743;
const ROWS = 70;
const VIEWBOX = '-1 -1 37.47 72';

const SITES = {
  hq: { name: '新北三重（總部）', lat: 25.0617, lng: 121.487 },
  taichung: { name: '台中', lat: 24.1477, lng: 120.6736 },
  kaohsiung: { name: '高雄', lat: 22.6273, lng: 120.3014 },
};

const mercY = (lat) => (Math.log(Math.tan(Math.PI / 4 + (lat * Math.PI) / 360)) * 180) / Math.PI;
const yTop = mercY(LAT_MAX);
const step = (yTop - mercY(LAT_MIN)) / ROWS;
const project = (lat, lng) => ({ x: (lng - LNG_MIN) / step, y: (yTop - mercY(lat)) / step });

const topo = JSON.parse(fs.readFileSync(new URL('./node_modules/world-atlas/countries-10m.json', import.meta.url), 'utf8'));
const taiwan = feature(topo, topo.objects.countries).features.find((f) => f.id === '158');
const polygons = taiwan.geometry.type === 'Polygon' ? [taiwan.geometry.coordinates] : taiwan.geometry.coordinates;
const ring = polygons.map((p) => p[0]).sort((a, b) => b.length - a.length)[0]; // 本島

const points = ring.map(([lng, lat]) => project(lat, lng));
const outline = 'M' + points.map((p) => `${p.x.toFixed(2)} ${p.y.toFixed(2)}`).join('L') + 'Z';
const bottom = Math.max(...points.map((p) => p.y));

// 錯位點陣：每個圖樣單元一列一般、一列位移半格
const g = DOT_GAP;
const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${VIEWBOX}" fill="${COLOR}">`
  + `<defs><pattern id="d" width="${g}" height="${g * 2}" patternUnits="userSpaceOnUse">`
  + `<circle cx="${g / 2}" cy="${g / 2}" r="${DOT_RADIUS}"/><circle cx="0" cy="${g * 1.5}" r="${DOT_RADIUS}"/><circle cx="${g}" cy="${g * 1.5}" r="${DOT_RADIUS}"/>`
  + `</pattern><clipPath id="t"><path d="${outline}"/></clipPath></defs>`
  + `<rect x="-1" y="-1" width="37.47" height="72" fill="url(#d)" clip-path="url(#t)"/></svg>\n`;
fs.writeFileSync(OUT, svg);

console.log(`${points.length} outline points, ${svg.length} bytes, viewBox="${VIEWBOX}"`);
console.log(`south tip y=${bottom.toFixed(2)} → 下方留白 ${(71 - bottom).toFixed(2)} 單位 = 欄寬 ${(((71 - bottom) / 37.47) * 100).toFixed(2)}%`);
for (const [key, s] of Object.entries(SITES)) {
  const p = project(s.lat, s.lng);
  console.log(`${key} (${s.name}): x=${p.x.toFixed(2)} y=${p.y.toFixed(2)}`);
}
