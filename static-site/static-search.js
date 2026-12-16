/* 静的版の絞り込み。/sale-list/ と /shops/ の GET フォームを、ブラウザ内でのフィルタに置き換える。 */
(function () {
  var form = document.querySelector('.sale-cal__list-filters');
  if (!form) return;
  var isShops = !!document.querySelector('.sale-cal__store-rows');
  var items = Array.prototype.slice.call(document.querySelectorAll(isShops ? '.sale-cal__store-rows > li' : '.sale-cal__result-bars > li'));
  if (!items.length) return;
  var PAGE = 30, shown = PAGE;

  function norm(s) { return (s || '').normalize('NFKC').toLowerCase(); }
  function val(name) { var el = form.elements[name]; return el ? String(el.value || '').trim() : ''; }
  function checkedVals(name) {
    return Array.prototype.slice.call(form.querySelectorAll('input[name="' + name + '"]:checked')).map(function (e) { return e.value; });
  }

  // 検索ボックス（トップの ?q=）は、フォームに欄が無いので隠し項目で持つ
  var q = '';
  var params = new URLSearchParams(location.search);
  q = (params.get('q') || '').trim();

  function setField(name, v) { var el = form.elements[name]; if (el && el.nodeType === 1 && v != null) el.value = v; }
  // URL → フォーム
  ['sale_cat', 'store', 'title', 'from', 'to', 'shop_q'].forEach(function (n) { if (params.has(n)) setField(n, params.get(n)); });
  if (params.has('cat') && !params.has('sale_cat')) setField('sale_cat', params.get('cat'));
  // state[] / state[0] / state のどれでも読む（サイト内リンクは state[0]=ended の形）
  function multi(base) {
    var out = [];
    params.forEach(function (v, k) { if (k === base || k.replace(/\[\d*\]$/, '') === base) out.push(v); });
    return out;
  }
  var tagsIn = multi('sale_tag');
  form.querySelectorAll('input[name="sale_tag[]"]').forEach(function (e) { e.checked = tagsIn.indexOf(e.value) >= 0; });
  if (!isShops) {
    var st = multi('state');
    if (!st.length) st = params.has('sf') ? ['active', 'upcoming', 'ended'] : ['active', 'upcoming'];
    form.querySelectorAll('input[name="state[]"]').forEach(function (e) { e.checked = st.indexOf(e.value) >= 0; });
  }

  var empty = document.createElement('p');
  empty.className = 'sale-cal__empty';
  empty.hidden = true;
  empty.textContent = isShops ? '該当するショップはありません。' : '該当するセールはありません。条件を減らしてお試しください。';
  var list = items[0].parentNode;
  list.parentNode.insertBefore(empty, list.nextSibling);

  var more = document.createElement('p');
  more.className = 'sale-cal__more-cta';
  more.hidden = true;
  more.innerHTML = '<button type="button" class="sale-cal__button">もっと見る</button>';
  empty.parentNode.insertBefore(more, empty.nextSibling);
  more.querySelector('button').addEventListener('click', function () { shown += PAGE; apply(false); });

  function match(li) {
    var d = li.dataset;
    if (isShops) {
      var c0 = val('sale_cat');
      if (c0 && c0 !== 'all' && d.cat !== c0) return false;
      var sq = norm(val('shop_q'));
      if (sq && norm(d.name).indexOf(sq) < 0) return false;
    } else {
      var states = checkedVals('state[]');
      if (states.length && states.indexOf(d.state) < 0) return false;
      var c1 = val('sale_cat');
      if (c1 && c1 !== 'all' && d.cat !== c1) return false;
      var store = val('store');
      if (store && d.store !== store && norm(d.storeName).indexOf(norm(store)) < 0) return false;
      var t = norm(val('title'));
      if (t && norm(d.titleBlob).indexOf(t) < 0) return false;
      if (q && norm(d.blob).indexOf(norm(q)) < 0) return false;
      var from = val('from'), to = val('to');
      if (from && d.end && d.end < from) return false;
      if (to && d.start && d.start > to) return false;
    }
    var need = checkedVals('sale_tag[]');
    if (need.length) {
      var labels = need.map(function (v) {
        var el = form.querySelector('input[name="sale_tag[]"][value="' + v + '"]');
        return el ? el.parentNode.textContent.trim() : v;
      });
      var have = (d.tags || '').split('|');
      for (var i = 0; i < labels.length; i++) if (have.indexOf(labels[i]) < 0) return false;
    }
    return true;
  }

  function apply(reset) {
    if (reset !== false) shown = PAGE;
    var n = 0, total = 0;
    items.forEach(function (li) {
      var ok = match(li);
      if (ok) { total++; }
      var vis = ok && n < shown;
      if (vis) n++;
      li.hidden = !vis;
      li.style.display = vis ? '' : 'none';
    });
    empty.hidden = total > 0;
    more.hidden = total <= shown;
    // フォーム → URL（共有・再読み込み用）
    var sp = new URLSearchParams();
    if (q) sp.set('q', q);
    ['sale_cat', 'store', 'title', 'from', 'to', 'shop_q'].forEach(function (nm) { var v = val(nm); if (v && !(nm === 'sale_cat' && v === 'all')) sp.set(nm, v); });
    checkedVals('sale_tag[]').forEach(function (v) { sp.append('sale_tag[]', v); });
    if (!isShops) { sp.set('sf', '1'); checkedVals('state[]').forEach(function (v) { sp.append('state[]', v); }); }
    if (!isShops) {
      // 既定（開催中＋開催予定のみ・ほかの条件なし）なら URL に条件を付けない
      var only = sp.toString() === 'sf=1&' + encodeURIComponent('state[]') + '=active&' + encodeURIComponent('state[]') + '=upcoming';
      if (only) sp = new URLSearchParams();
    }
    var qs = sp.toString();
    var next = location.pathname + (qs ? '?' + qs : '');
    if (next !== location.pathname + location.search) {
      try { history.replaceState(null, '', next); } catch (e) {}
    }
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); apply(); }, true);
  apply();
})();
