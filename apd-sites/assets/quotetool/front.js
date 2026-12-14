/* Tradie quote tool — front bundle. Plain JavaScript, no libraries.
 *
 * Two small jobs:
 *   1. Mount the estimate calculator on any .tqt-embed div (shortcode/block).
 *   2. Wire the Accept / Not this time buttons on a shared quote page.
 *
 * The maths itself lives on the server (POST /public/estimate), so the tool on
 * a page and a saved quote can never disagree.
 */
(function () {
  'use strict';

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text !== undefined && text !== null) { n.textContent = text; }
    return n;
  }

  function money(value) {
    var v = Number(value);
    if (isNaN(v)) { v = 0; }
    return 'A$' + v.toFixed(2);
  }

  function postJSON(url, body, nonce) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce || '' },
      credentials: 'same-origin',
      body: JSON.stringify(body || {})
    }).then(function (res) {
      return res.json().then(function (data) {
        return { ok: res.ok, status: res.status, data: data };
      });
    });
  }

  /* ---------------------------------------------------------------- *
   * The estimate calculator (shortcode and block)
   * ---------------------------------------------------------------- */

  function mountEmbed(root) {
    var api = root.getAttribute('data-api') || '';
    var nonce = root.getAttribute('data-nonce') || '';
    var preset = root.getAttribute('data-trade') || '';
    if (!api) { return; }

    root.textContent = '';
    var status = el('p', 'mut', 'Loading the estimate tool…');
    root.appendChild(status);

    fetch(api + '/public/embed-rates', { credentials: 'same-origin' })
      .then(function (res) { return res.json(); })
      .then(function (data) { buildEmbed(root, api, nonce, preset, data); })
      .catch(function () {
        status.textContent = 'Sorry, the estimate tool could not load. Please ask this business for a written quote.';
      });
  }

  function buildEmbed(root, api, nonce, preset, data) {
    var trades = (data && data.trades) || [];
    var templates = (data && data.templates) || [];
    if (!trades.length || !templates.length) {
      root.textContent = 'The estimate tool is being set up. Please check back soon.';
      return;
    }

    root.textContent = '';
    var form = el('form', 'tqt-form');

    var tradeWrap = el('div', 'tqt-field');
    tradeWrap.appendChild(el('label', null, 'Trade'));
    var tradeSel = el('select', null);
    trades.forEach(function (t) {
      var o = el('option', null, t.label);
      o.value = t.id;
      if (t.id === preset) { o.selected = true; }
      tradeSel.appendChild(o);
    });
    tradeWrap.appendChild(tradeSel);
    form.appendChild(tradeWrap);

    var typeWrap = el('div', 'tqt-field');
    typeWrap.appendChild(el('label', null, 'Job type'));
    var typeSel = el('select', null);
    typeWrap.appendChild(typeSel);
    form.appendChild(typeWrap);

    var inputWrap = el('div', 'tqt-inputs');
    form.appendChild(inputWrap);

    var submit = el('button', 'btn big', 'Get estimate');
    submit.type = 'submit';
    form.appendChild(submit);

    var result = el('div', 'tqt-result');
    form.appendChild(result);

    root.appendChild(form);

    function templatesFor(trade) {
      return templates.filter(function (t) { return t.trade === trade; });
    }

    function renderTypes() {
      var list = templatesFor(tradeSel.value);
      typeSel.textContent = '';
      list.forEach(function (t) {
        var o = el('option', null, t.name);
        o.value = t.id;
        typeSel.appendChild(o);
      });
      renderInputs();
    }

    function currentTemplate() {
      var list = templatesFor(tradeSel.value);
      for (var i = 0; i < list.length; i++) {
        if (list[i].id === typeSel.value) { return list[i]; }
      }
      return list[0] || null;
    }

    function renderInputs() {
      var tpl = currentTemplate();
      inputWrap.textContent = '';
      if (!tpl) { return; }
      (tpl.inputs || []).forEach(function (inp) {
        var field = el('div', 'tqt-field');
        var label = el('label', null, inp.label + (inp.unit ? ' (' + inp.unit + ')' : ''));
        var input = el('input');
        input.type = 'number';
        input.name = inp.key;
        input.value = inp['default'];
        if (inp.min !== undefined && inp.min !== null) { input.min = inp.min; }
        if (inp.max !== undefined && inp.max !== null) { input.max = inp.max; }
        if (inp.step !== undefined && inp.step !== null) { input.step = inp.step; }
        label.setAttribute('for', 'tqt-' + inp.key);
        input.id = 'tqt-' + inp.key;
        field.appendChild(label);
        field.appendChild(input);
        inputWrap.appendChild(field);
      });
    }

    tradeSel.addEventListener('change', renderTypes);
    typeSel.addEventListener('change', renderInputs);

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var tpl = currentTemplate();
      if (!tpl) { return; }
      var inputs = {};
      inputWrap.querySelectorAll('input[name]').forEach(function (input) {
        inputs[input.name] = input.value;
      });
      submit.disabled = true;
      result.textContent = '';
      result.appendChild(el('p', 'mut', 'Working out your estimate…'));
      postJSON(api + '/public/estimate', { template: tpl.id, inputs: inputs }, nonce)
        .then(function (r) {
          if (!r.ok) {
            result.textContent = '';
            result.appendChild(el('p', 'tqt-error', 'Sorry, we could not work out an estimate just now. Please try again.'));
            return;
          }
          renderEstimate(result, r.data);
        })
        .catch(function () {
          result.textContent = '';
          result.appendChild(el('p', 'tqt-error', 'Sorry, we could not work out an estimate just now. Please try again.'));
        })
        .then(function () { submit.disabled = false; });
    });

    renderTypes();
  }

  function renderEstimate(result, data) {
    result.textContent = '';
    var lines = (data && data.lines) || [];
    var totals = (data && data.totals) || {};

    if (lines.length) {
      var dl = el('dl', 'tqt-lines');
      lines.forEach(function (line) {
        dl.appendChild(el('dt', null, line.description || line.label || ''));
        var qty = Number(line.quantity) || 0;
        var unit = line.unit || '';
        var dd = el('dd', null, money(line.unit_price) + (qty && unit ? ' × ' + qty + ' ' + unit : ''));
        dl.appendChild(dd);
      });
      result.appendChild(dl);
    }

    var card = el('div', 'tqt-total');
    card.appendChild(el('span', 'mut', 'Estimate'));
    card.appendChild(el('strong', null, money(totals.total)));
    result.appendChild(card);

    if (data.estimate_only) {
      result.appendChild(el('p', 'mut', data.estimate_only));
    }
    if (data.gst_note) {
      result.appendChild(el('p', 'mut', data.gst_note));
    }
  }

  /* ---------------------------------------------------------------- *
   * Accept / decline on a shared quote page
   * ---------------------------------------------------------------- */

  function mountRespond() {
    var boxes = document.querySelectorAll('.tqt-respond[data-api]');
    boxes.forEach(function (box) {
      var api = box.getAttribute('data-api') || '';
      var nonce = box.getAttribute('data-nonce') || '';
      var msg = box.querySelector('[data-tqt-respond-msg]');
      var buttons = box.querySelectorAll('[data-tqt-respond]');
      if (!api || !buttons.length) { return; }

      buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
          var choice = btn.getAttribute('data-tqt-respond');
          var code = btn.getAttribute('data-code') || '';
          if (!choice || !code) { return; }
          buttons.forEach(function (b) { b.disabled = true; });
          if (msg) { msg.textContent = 'Sending…'; }
          postJSON(api + '/public/quote/' + code + '/respond', { response: choice }, nonce)
            .then(function (r) {
              if (!r.ok) {
                if (msg) { msg.textContent = 'Sorry, that did not send. Please try again.'; }
                buttons.forEach(function (b) { b.disabled = false; });
                return;
              }
              if (msg) {
                msg.textContent = choice === 'accept'
                  ? 'Thank you. Your choice has been sent to the business.'
                  : 'Thank you. Your choice has been sent to the business.';
              }
            })
            .catch(function () {
              if (msg) { msg.textContent = 'Sorry, that did not send. Please try again.'; }
              buttons.forEach(function (b) { b.disabled = false; });
            });
        });
      });
    });
  }

  function start() {
    document.querySelectorAll('.tqt-embed').forEach(mountEmbed);
    mountRespond();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
