/* خريطة بسيطة لاختيار المكان — من غير أي مكتبة برّه.
   الدبوس ثابت في النص، العميل بيحرّك الخريطة تحته. */
(function () {
  'use strict';

  var TILE = 256;

  function lonToX(lon, z) { return (lon + 180) / 360 * Math.pow(2, z) * TILE; }
  function latToY(lat, z) {
    var r = lat * Math.PI / 180;
    return (1 - Math.log(Math.tan(r) + 1 / Math.cos(r)) / Math.PI) / 2 * Math.pow(2, z) * TILE;
  }
  function xToLon(x, z) { return x / (Math.pow(2, z) * TILE) * 360 - 180; }
  function yToLat(y, z) {
    var n = Math.PI - 2 * Math.PI * y / (Math.pow(2, z) * TILE);
    return 180 / Math.PI * Math.atan(0.5 * (Math.exp(n) - Math.exp(-n)));
  }

  function build(box) {
    var base = (document.querySelector('meta[name="app-base"]') || {}).content || '';
    var z    = parseInt(box.getAttribute('data-zoom'), 10) || 15;
    var lat  = parseFloat(box.getAttribute('data-lat'));
    var lng  = parseFloat(box.getAttribute('data-lng'));
    if (isNaN(lat) || isNaN(lng)) { lat = 30.0305; lng = 31.4880; }

    var layer = box.querySelector('[data-tiles]');
    var zoomIn = box.querySelector('[data-zoom-in]');
    var zoomOut = box.querySelector('[data-zoom-out]');
    if (!layer) { return null; }

    // مركز الخريطة بإحداثيات بكسل العالم
    var cx = lonToX(lng, z);
    var cy = latToY(lat, z);
    var tiles = {};

    function render() {
      var w = box.clientWidth, h = box.clientHeight;
      if (!w || !h) { return; }

      var left = cx - w / 2, top = cy - h / 2;
      var x0 = Math.floor(left / TILE), y0 = Math.floor(top / TILE);
      var x1 = Math.floor((left + w) / TILE), y1 = Math.floor((top + h) / TILE);
      var max = Math.pow(2, z) - 1;
      var seen = {};

      for (var ty = y0; ty <= y1; ty++) {
        for (var tx = x0; tx <= x1; tx++) {
          if (ty < 0 || ty > max) { continue; }
          var wx = ((tx % (max + 1)) + max + 1) % (max + 1);   // لفّ حوالين الكرة
          var id = z + '/' + wx + '/' + ty;
          var key = id + '@' + tx;
          seen[key] = true;

          var img = tiles[key];
          if (!img) {
            img = document.createElement('img');
            img.src = base + 'index.php?r=tile&z=' + z + '&x=' + wx + '&y=' + ty;
            img.alt = '';
            img.className = 'pm-tile';
            img.draggable = false;
            layer.appendChild(img);
            tiles[key] = img;
          }
          img.style.transform = 'translate(' + (tx * TILE - left) + 'px,' + (ty * TILE - top) + 'px)';
        }
      }

      Object.keys(tiles).forEach(function (key) {
        if (!seen[key]) { layer.removeChild(tiles[key]); delete tiles[key]; }
      });
    }

    function clearTiles() {
      Object.keys(tiles).forEach(function (k) { layer.removeChild(tiles[k]); });
      tiles = {};
    }

    function setZoom(nz) {
      nz = Math.max(4, Math.min(18, nz));
      if (nz === z) { return; }
      var la = yToLat(cy, z), lo = xToLon(cx, z);
      z = nz;
      cx = lonToX(lo, z); cy = latToY(la, z);
      clearTiles();
      render();
    }

    // السحب — ماوس ولمس
    var dragging = false, lastX = 0, lastY = 0, moved = 0;
    function down(ev) {
      dragging = true; moved = 0;
      var p = ev.touches ? ev.touches[0] : ev;
      lastX = p.clientX; lastY = p.clientY;
      box.classList.add('is-dragging');
    }
    function move(ev) {
      if (!dragging) { return; }
      var p = ev.touches ? ev.touches[0] : ev;
      var dx = p.clientX - lastX, dy = p.clientY - lastY;
      lastX = p.clientX; lastY = p.clientY;
      moved += Math.abs(dx) + Math.abs(dy);
      cx -= dx; cy -= dy;
      var max = Math.pow(2, z) * TILE;
      cy = Math.max(0, Math.min(max, cy));
      render();
      if (ev.cancelable) { ev.preventDefault(); }
    }
    function up() { dragging = false; box.classList.remove('is-dragging'); }

    box.addEventListener('mousedown', down);
    window.addEventListener('mousemove', move);
    window.addEventListener('mouseup', up);
    box.addEventListener('touchstart', down, { passive: true });
    box.addEventListener('touchmove', move, { passive: false });
    box.addEventListener('touchend', up);

    if (zoomIn) { zoomIn.addEventListener('click', function () { setZoom(z + 1); }); }
    if (zoomOut) { zoomOut.addEventListener('click', function () { setZoom(z - 1); }); }

    window.addEventListener('resize', render);

    return {
      render: render,
      centre: function () { return [yToLat(cy, z), xToLon(cx, z)]; },
      goTo: function (la, lo, nz) {
        if (nz) { z = Math.max(4, Math.min(18, nz)); }
        cx = lonToX(lo, z); cy = latToY(la, z);
        clearTiles(); render();
      }
    };
  }

  window.badrPickMap = build;
}());
