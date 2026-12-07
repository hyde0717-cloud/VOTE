/* =====================================================================
   投票趣 — 前端互動（漸進增強）
   所有驗證皆以伺服器端為準；關閉 JavaScript 時頁面仍可正常使用。
   ===================================================================== */
(function () {
  'use strict';

  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  // 讓 CSS 可以用 .js 判斷「JavaScript 已啟用」，只在有 JS 時顯示的元件依此顯示
  document.documentElement.classList.add('js');

  /* 1. 複選上限：<form data-max-choices="3"> 選滿後停用其他選項 */
  $$('form[data-max-choices]').forEach(function (form) {
    var max = parseInt(form.dataset.maxChoices, 10);
    var boxes = $$('input[type="checkbox"][name="options[]"]', form);
    var counter = form.querySelector('[data-choice-count]');

    function update() {
      var checked = boxes.filter(function (b) { return b.checked; }).length;
      boxes.forEach(function (b) { b.disabled = !b.checked && checked >= max; });
      if (counter) counter.textContent = checked;
    }
    boxes.forEach(function (b) { b.addEventListener('change', update); });
    update();
  });

  /* 2. 防止連點：<form data-once> 送出後停用送出按鈕 */
  $$('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      // 延後到下一輪再停用：若在 submit 當下停用，被按下按鈕的 name/value（如 save=publish）不會被送出
      setTimeout(function () {
        $$('button[type="submit"]', form).forEach(function (btn) {
          btn.disabled = true;
          if (btn.dataset.loadingText) btn.textContent = btn.dataset.loadingText;
        });
      }, 0);
    });
  });

  /* 3. 操作確認：<button data-confirm="確定要下架嗎？"> */
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-confirm]');
    if (el && !window.confirm(el.dataset.confirm)) e.preventDefault();
  });

  /* 4. 複製連結：無 JS 時只顯示網址文字，有 JS 才顯示按鈕 */
  $$('[data-copy]').forEach(function (btn) {
    var input = document.getElementById(btn.dataset.copy);
    if (!input || !navigator.clipboard) return;
    btn.hidden = false;
    btn.addEventListener('click', function () {
      navigator.clipboard.writeText(input.value).then(function () {
        var text = btn.textContent;
        btn.textContent = '已複製！';
        setTimeout(function () { btn.textContent = text; }, 2000);
      });
    });
  });

  /* 5. 截止倒數：<span data-deadline="2026-12-10T18:00:00+08:00">剩 6 天</span> */
  function renderCountdown() {
    $$('[data-deadline]').forEach(function (el) {
      var diff = new Date(el.dataset.deadline) - new Date();
      var text;
      if (diff <= 0) {
        text = '已截止';
      } else {
        var mins = Math.floor(diff / 60000);
        var days = Math.floor(mins / 1440);
        var hours = Math.floor((mins % 1440) / 60);
        text = days > 0 ? '剩 ' + days + ' 天' : (hours > 0 ? '剩 ' + hours + ' 小時 ' + (mins % 60) + ' 分' : '剩 ' + mins + ' 分鐘');
      }
      el.textContent = '⏰ ' + text;
      el.classList.toggle('is-urgent', diff > 0 && diff < 86400000);
    });
  }
  if (document.querySelector('[data-deadline]')) {
    renderCountdown();
    setInterval(renderCountdown, 60000);
  }

  /* 6. 後台選項編輯器：新增、刪除、上下移動 */
  $$('[data-option-editor]').forEach(function (list) {
    var template = document.getElementById(list.dataset.template);
    var addBtn = document.querySelector('[data-add-option="' + list.id + '"]');
    var countEl = document.querySelector('[data-option-count="' + list.id + '"]');
    var MIN = 2, MAX = 20;

    function refresh() {
      var rows = $$('.option-row', list);
      rows.forEach(function (row, i) {
        var up = row.querySelector('[data-move="up"]');
        var down = row.querySelector('[data-move="down"]');
        var del = row.querySelector('[data-remove]');
        if (up) up.disabled = i === 0;
        if (down) down.disabled = i === rows.length - 1;
        if (del) del.disabled = rows.length <= MIN;
      });
      if (addBtn) addBtn.disabled = rows.length >= MAX;
      if (countEl) countEl.textContent = rows.length + ' / ' + MAX;
    }

    list.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var row = btn.closest('.option-row');
      if (btn.dataset.move === 'up' && row.previousElementSibling) {
        list.insertBefore(row, row.previousElementSibling);
      } else if (btn.dataset.move === 'down' && row.nextElementSibling) {
        list.insertBefore(row.nextElementSibling, row);
      } else if (btn.hasAttribute('data-remove')) {
        row.remove();
      }
      refresh();
    });

    if (addBtn && template) {
      addBtn.hidden = false;
      addBtn.addEventListener('click', function () {
        list.appendChild(template.content.cloneNode(true));
        list.lastElementChild.querySelector('input[type="text"]').focus();
        refresh();
      });
    }
    refresh();
  });
})();
