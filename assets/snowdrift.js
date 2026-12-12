/*!
 * Idealabs Snowdrift — Accumulating Snow (free)
 * Light snow that falls and piles up on headings, menu, images and buttons.
 * Decorative only: one fixed canvas that ignores clicks (pointer-events: none).
 */
(function () {
	'use strict';

	var W = window, D = document;
	if (!W.requestAnimationFrame || !D.createElement('canvas').getContext) return;

	var C = W.LetItSnowConfig || {};
	function num(v, d) { v = parseFloat(v); return isFinite(v) ? v : d; }
	function mq(q) { return !!(W.matchMedia && W.matchMedia(q).matches); }

	var mobile = mq('(max-width: 767px), (pointer: coarse)');
	if (mobile && C.mobile === false) return;
	// Con «reducir movimiento» no cae nieve; gorro, árbol y guirnalda quedan quietos.
	var still = C.respectReducedMotion !== false && mq('(prefers-reduced-motion: reduce)');

	var T = C.targets || {};
	var cfg = {
		density: num(C.density, 1),
		passRatio: Math.min(0.9, Math.max(0, num(C.passRatio, 0.3))),
		maxDepth: Math.max(2, num(C.maxDepth, 12)),
		accum: Math.max(0.1, num(C.accumRate, 0.55)),
		shake: C.shakeOnHover !== false && !still,
		zIndex: C.zIndex || 2147483000
	};

	// ---------- Qué elementos reciben nieve ----------
	var SEL_TEXT = [], SEL_BOX = [];
	if (T.headings !== false) SEL_TEXT.push('h1', 'h2', 'h3');
	if (T.menu !== false) SEL_TEXT.push('nav a', '.menu-item > a', '.elementor-nav-menu a', '.main-navigation a');
	if (T.buttons !== false) SEL_BOX.push('button', '.button', '.btn', '.elementor-button', '.wp-block-button__link', 'input[type="submit"]', 'input[type="button"]');
	if (T.images !== false) SEL_BOX.push('img', 'video');
	if (C.extraSelectors) SEL_BOX.push(C.extraSelectors);
	var EXCLUDE = '.sub-menu, .children, .dropdown-menu, .elementor-nav-menu--dropdown, [aria-hidden="true"], .let-it-snow-off' +
		(C.excludeSelectors ? ', ' + C.excludeSelectors : '');


	var MAX_TARGETS = mobile ? 60 : 140;
	var CW = 3;            // ancho de cada columna de nieve (px)
	var EDGE = 8;          // en los bordes la nieve se adelgaza (px)

	var canvas, ctx, dpr = 1, vw = 0, vh = 0;
	var targets = [], byEl = new Map(), visible = [];
	var flakes = [], bits = [];
	var dirty = true, raf = 0, last = 0, timers = [], running = false;
	var minFrame = (mobile || (navigator.hardwareConcurrency || 8) <= 4) ? 1000 / 31 : 1000 / 61;
	var range = D.createRange();

	function safeQuery(sel) {
		if (!sel) return [];
		try { return D.querySelectorAll(sel); } catch (e) { return []; }
	}
	function excluded(el) {
		try { return el.closest(EXCLUDE) !== null; } catch (e) { return false; }
	}
	// Oculto por estilo: transparente, invisible o recortado (texto solo para lectores de pantalla)
	function styleHidden(el) {
		if (el.checkVisibility && !el.checkVisibility({ opacityProperty: true, visibilityProperty: true })) return true;
		for (var n = el, d = 0; n && n !== D.body && d < 4; n = n.parentElement, d++) {
			var cs = getComputedStyle(n);
			if (cs.clip && cs.clip !== 'auto' && (cs.position === 'absolute' || cs.position === 'fixed')) return true;
			if (cs.clipPath && /inset\(\s*50%|circle\(\s*0/.test(cs.clipPath)) return true;
			if (cs.opacity === '0' || cs.visibility === 'hidden') return true;
		}
		return false;
	}

	// ---------- Inventario de elementos (cada 2,5 s) ----------
	function scan() {
		var seen = new Set(), list = [];
		function add(nodes, text) {
			for (var i = 0; i < nodes.length && list.length < MAX_TARGETS; i++) {
				var el = nodes[i];
				if (seen.has(el) || excluded(el)) continue;
				// una imagen dentro de un botón ya está cubierta por el botón
				if (!text && el.tagName === 'IMG' && el.closest('button, .button, .elementor-button')) continue;
				seen.add(el);
				var t = byEl.get(el);
				if (!t) {
					t = { el: el, text: text, x: 0, w: 0, top: 0, vis: false, hidden: false, cols: null, fs: 16 };
					if (text) t.fs = parseFloat(getComputedStyle(el).fontSize) || 16;
				}
				t.off = styleHidden(el);
				list.push(t);
			}
		}
		if (!still) {
			add(safeQuery(SEL_TEXT.join(',')), true);
			add(safeQuery(SEL_BOX.join(',')), false);
		}
		byEl = new Map();
		for (var j = 0; j < list.length; j++) byEl.set(list[j].el, list[j]);
		targets = list;
		dirty = true;
	}

	// ---------- Posición de cada superficie (solo lecturas, sin tocar el DOM) ----------
	function measure() {
		visible = [];
		for (var i = 0; i < targets.length; i++) {
			var t = targets[i], el = t.el, x = 0, w = 0, top = 0;
			if (t.off || !el.isConnected) { t.vis = false; continue; }
			if (t.text) {
				range.selectNodeContents(el);
				var rs = range.getClientRects(), minTop = Infinity, k, r;
				for (k = 0; k < rs.length; k++) { r = rs[k]; if (r.width > 2 && r.top < minTop) minTop = r.top; }
				if (minTop === Infinity) { t.vis = false; continue; }
				var l = Infinity, rgt = -Infinity;
				for (k = 0; k < rs.length; k++) {
					r = rs[k];
					if (r.width > 2 && r.top <= minTop + 3) { if (r.left < l) l = r.left; if (r.right > rgt) rgt = r.right; }
				}
				x = l; w = rgt - l; top = minTop + t.fs * 0.18; // apoya la nieve sobre las letras, no sobre la caja
			} else {
				var b = el.getBoundingClientRect();
				if (b.width < 60 || b.height < 24) { t.vis = false; continue; }
				x = b.left; w = b.width; top = b.top;
			}
			t.vis = w > 8 && top > -40 && top < vh + 5 && x < vw && x + w > 0;
			if (!t.vis) continue;
			if (!t.cols || Math.abs(t.w - w) > CW) resample(t, w);
			t.x = x; t.w = w; t.top = top;
			if (!t.hidden) visible.push(t);
		}
	}

	function resample(t, w) {
		var n = Math.max(1, Math.ceil(w / CW)), cols = new Float32Array(n), old = t.cols;
		if (old && old.length) for (var i = 0; i < n; i++) cols[i] = old[Math.min(old.length - 1, Math.floor(i * old.length / n))];
		t.cols = cols;
		t.cap = new Float32Array(n);
		var depth = cfg.maxDepth * (t.text ? 0.75 : 1);
		for (var j = 0; j < n; j++) {
			var e = Math.min(j + 0.5, n - j - 0.5) * CW / EDGE;
			t.cap[j] = depth * Math.pow(Math.min(1, e), 0.7);
		}
	}

	// Un header fijo o un menú abierto tapa el elemento: no dibujar su nieve encima
	function occlusion() {
		for (var i = 0; i < targets.length; i++) {
			var t = targets[i];
			if (!t.vis) { t.hidden = false; continue; }
			var px = Math.min(vw - 1, Math.max(0, t.x + t.w / 2)), py = Math.min(vh - 1, Math.max(0, t.top + 2));
			var hit = D.elementFromPoint(px, py);
			t.hidden = !!hit && !(hit === t.el || t.el.contains(hit) || hit.contains(t.el));
		}
		dirty = true;
	}

	// ---------- Copos ----------
	function flakeCount() {
		if (still) return 0;
		var n = Math.round(Math.min(mobile ? 70 : 170, vw * vh / 9000) * cfg.density);
		return Math.max(10, n);
	}
	function newFlake(f, anywhere) {
		f = f || {};
		var pass = Math.random() < cfg.passRatio;
		f.solid = !pass;
		if (pass && Math.random() < 0.5) {        // primer plano: grandes, rápidos, cruzan todo
			f.r = 2.6 + Math.random() * 2; f.vy = 1.3 + Math.random() * 0.9; f.a = 0.95;
		} else if (pass) {                         // fondo: pequeños y lentos
			f.r = 0.7 + Math.random() * 0.7; f.vy = 0.35 + Math.random() * 0.35; f.a = 0.6;
		} else {                                   // los que se posan
			f.r = 1.2 + Math.random() * 1.5; f.vy = 0.6 + Math.random() * 0.6; f.a = 0.9;
		}
		f.x = Math.random() * vw;
		f.y = anywhere ? Math.random() * vh : -10 - Math.random() * 40;
		f.sa = 0.2 + Math.random() * 0.5;          // amplitud del vaivén
		f.sf = 0.6 + Math.random() * 1.2;          // frecuencia del vaivén
		f.ph = Math.random() * 6.28;
		return f;
	}
	function fillFlakes() {
		var n = flakeCount();
		while (flakes.length < n) flakes.push(newFlake(null, true));
		if (flakes.length > n) flakes.length = n;
	}

	function deposit(t, x, r) {
		var cols = t.cols, cap = t.cap, n = cols.length;
		var c = Math.floor((x - t.x) / CW), s = Math.max(1, Math.round(r * 1.5 / CW));
		for (var k = -s; k <= s; k++) {
			var i = c + k;
			if (i < 0 || i >= n) continue;
			cols[i] = Math.min(cap[i], cols[i] + r * cfg.accum * (1 - Math.abs(k) / (s + 1)));
		}
		// ángulo de reposo: la nieve se desliza hacia los lados
		var a = Math.max(0, c - s - 4), b = Math.min(n - 1, c + s + 4);
		for (var p = 0; p < 2; p++) {
			for (var j = a; j < b; j++) {
				var d = cols[j] - cols[j + 1];
				if (d > 1.4) { var m = (d - 1.4) / 2; cols[j] -= m; cols[j + 1] = Math.min(cap[j + 1], cols[j + 1] + m); }
				else if (d < -1.4) { var m2 = (-d - 1.4) / 2; cols[j + 1] -= m2; cols[j] = Math.min(cap[j], cols[j] + m2); }
			}
		}
	}

	function update(dt, now) {
		var wind = Math.sin(now / 7000) * 0.35 + Math.sin(now / 2300) * 0.1, s = now / 1000;
		for (var i = 0; i < flakes.length; i++) {
			var f = flakes[i], py = f.y;
			f.y += f.vy * dt;
			f.x += (wind * (f.solid ? 1 : 1.3) + Math.sin(s * f.sf + f.ph) * f.sa) * dt;
			if (f.x < -10) f.x += vw + 20; else if (f.x > vw + 10) f.x -= vw + 20;
			if (f.y > vh + 10) { newFlake(f, false); continue; }
			if (!f.solid) continue;
			for (var k = 0; k < visible.length; k++) {
				var t = visible[k];
				if (f.x < t.x || f.x >= t.x + t.w) continue;
				var c = Math.floor((f.x - t.x) / CW), surf = t.top - (t.cols[c] || 0);
				if (py <= surf && f.y >= surf) { deposit(t, f.x, f.r); newFlake(f, false); break; }
			}
		}
		for (var j = bits.length - 1; j >= 0; j--) {
			var b = bits[j];
			b.vy += 0.12 * dt; b.y += b.vy * dt; b.x += b.vx * dt;
			if (b.y > vh + 10) bits.splice(j, 1);
		}
	}

	// ---------- Dibujo ----------
	function draw() {
		ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
		ctx.clearRect(0, 0, vw, vh);

		// nieve acumulada
		ctx.fillStyle = '#ffffff';
		ctx.strokeStyle = 'rgba(130,155,185,0.55)';
		ctx.lineWidth = 1;
		for (var i = 0; i < visible.length; i++) {
			var t = visible[i], cols = t.cols, n = cols.length, any = false;
			for (var q = 0; q < n; q++) if (cols[q] > 0.4) { any = true; break; }
			if (!any) continue;
			ctx.beginPath();
			ctx.moveTo(t.x, t.top);
			for (var c = 0; c < n; c++) ctx.lineTo(t.x + c * CW + CW / 2, t.top - cols[c]);
			ctx.lineTo(t.x + t.w, t.top);
			ctx.closePath();
			ctx.fill();
			ctx.stroke();
		}

		// copos (con borde suave para que se vean también sobre fondo blanco)
		ctx.strokeStyle = 'rgba(120,145,175,0.45)';
		ctx.lineWidth = 0.6;
		for (var j = 0; j < flakes.length; j++) {
			var f = flakes[j];
			if (f.y < -5) continue;
			ctx.globalAlpha = f.a;
			ctx.beginPath();
			ctx.arc(f.x, f.y, f.r, 0, 6.2832);
			ctx.fill();
			if (f.r > 1) ctx.stroke();
		}
		ctx.globalAlpha = 1;
		for (var k = 0; k < bits.length; k++) {
			var b = bits[k];
			ctx.beginPath();
			ctx.arc(b.x, b.y, b.r, 0, 6.2832);
			ctx.fill();
			ctx.stroke();
		}
	}

	// ---------- Al pasar el mouse, la nieve se cae ----------
	function shake(e) {
		var el = e.target;
		for (var d = 0; el && d < 5; d++, el = el.parentElement) {
			var t = byEl.get(el);
			if (!t || !t.cols || !t.vis) continue;
			var cols = t.cols;
			for (var i = 0; i < cols.length; i++) {
				if (cols[i] > 1 && i % 3 === 0 && bits.length < 220) {
					bits.push({ x: t.x + i * CW, y: t.top - cols[i] / 2, r: 1 + Math.random() * 1.6, vx: (Math.random() - 0.5) * 0.8, vy: -0.6 - Math.random() * 0.8 });
				}
				cols[i] = 0;
			}
			return;
		}
	}

	// ---------- Ciclo ----------
	function resize() {
		dpr = Math.min(W.devicePixelRatio || 1, mobile ? 1.5 : 2);
		vw = W.innerWidth; vh = W.innerHeight;
		canvas.width = Math.round(vw * dpr); canvas.height = Math.round(vh * dpr);
		fillFlakes();
		dirty = true;
	}
	function frame(now) {
		raf = W.requestAnimationFrame(frame);
		if (still && !dirty) return;          // sin animación: solo se redibuja si algo se movió
		var el = now - last;
		if (el < minFrame) return;
		var dt = Math.min(el, 60) / 16.67;
		last = now;
		if (dirty) { measure(); dirty = false; }
		update(dt, now);
		draw();
	}
	function markDirty() { dirty = true; }

	function start() {
		if (running) return;
		running = true;
		canvas = D.createElement('canvas');
		canvas.className = 'let-it-snow';
		canvas.setAttribute('aria-hidden', 'true');
		canvas.style.cssText = 'position:fixed;left:0;top:0;width:100%;height:100%;pointer-events:none;z-index:' + cfg.zIndex + ';';
		D.body.appendChild(canvas);
		ctx = canvas.getContext('2d');
		resize();
		scan();
		W.addEventListener('resize', resize, { passive: true });
		W.addEventListener('scroll', markDirty, { passive: true });
		if (cfg.shake) D.addEventListener('pointerover', shake, { passive: true });
		timers.push(setInterval(scan, 2500), setInterval(markDirty, 500), setInterval(occlusion, 400));
		last = 0;
		raf = W.requestAnimationFrame(frame);
	}
	function stop() {
		if (!running) return;
		running = false;
		W.cancelAnimationFrame(raf);
		timers.forEach(clearInterval); timers = [];
		W.removeEventListener('resize', resize);
		W.removeEventListener('scroll', markDirty);
		D.removeEventListener('pointerover', shake);
		if (canvas && canvas.parentNode) canvas.parentNode.removeChild(canvas);
	}
	W.LetItSnow = { start: start, stop: stop };

	// Arranca después de cargar la página, para no competir con el contenido principal
	function boot() {
		var go = function () { if (D.body) start(); };
		if (W.requestIdleCallback) W.requestIdleCallback(go, { timeout: 2000 }); else setTimeout(go, 300);
	}
	if (D.readyState === 'complete') boot(); else W.addEventListener('load', boot, { once: true });
})();
