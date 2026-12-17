// 后台交互脚本：删除二次确认、toast、抽屉/弹层、批量操作条、⌘K 全局搜索
(function () {
    'use strict';

    // 删除前二次点击确认，避免误触；不用原生 confirm，防止内嵌浏览器阻塞。
    window.armConfirm = function (btn) {
        if (!btn) return true;
        if (btn.dataset.armed === '1') {
            btn.dataset.armed = '0';
            return true;
        }
        if (btn.dataset.timer) clearTimeout(Number(btn.dataset.timer));
        btn.dataset.armed = '1';
        btn.dataset.original = btn.textContent;
        btn.textContent = btn.dataset.armLabel || '再点一次确认';
        btn.classList.add('is-armed');
        btn.dataset.timer = setTimeout(function () {
            btn.dataset.armed = '0';
            btn.textContent = btn.dataset.original;
            btn.classList.remove('is-armed');
        }, 4000);
        return false;
    };

    // 右下角 toast：替代顶部常驻提示条，长页面滚动后也能看到结果
    window.toast = function (message, tone) {
        var stack = document.getElementById('toast-stack');
        if (!stack || !message) return;
        var el = document.createElement('div');
        el.className = 'toast' + (tone ? ' toast-' + tone : '');
        el.textContent = message;
        stack.appendChild(el);
        setTimeout(function () {
            el.classList.add('toast-out');
            setTimeout(function () { el.remove(); }, 240);
        }, 3600);
    };

    document.addEventListener('DOMContentLoaded', function () {
        var script = document.currentScript || document.querySelector('script[data-search-url]');
        var searchUrl = script ? script.dataset.searchUrl : '/admin/search';
        var flash = script ? script.dataset.flash : '';

        if (flash) window.toast(flash, 'ok');

        // 抽屉 / 弹层：按钮带 data-dialog-open="id" 就打开对应 dialog
        document.querySelectorAll('[data-dialog-open]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var dlg = document.getElementById(btn.dataset.dialogOpen);
                if (!dlg) return;

                if (btn.dataset.fill) {
                    var payload = JSON.parse(btn.dataset.fill);
                    Object.keys(payload).forEach(function (key) {
                        var field = dlg.querySelector('[name="' + key + '"]');
                        if (!field) return;
                        if (field.type === 'checkbox') field.checked = !!payload[key];
                        else field.value = payload[key] === null ? '' : payload[key];
                    });
                }
                if (btn.dataset.action) {
                    var form = dlg.querySelector('form');
                    if (form) form.setAttribute('action', btn.dataset.action);
                }
                var title = dlg.querySelector('[data-dialog-title]');
                if (title && btn.dataset.title) title.textContent = btn.dataset.title;
                dlg.showModal();
            });
        });

        document.querySelectorAll('dialog [data-dialog-close]').forEach(function (btn) {
            btn.addEventListener('click', function () { btn.closest('dialog').close(); });
        });

        // ⌘K / Ctrl+K 全局搜索
        var dlg = document.getElementById('cmd-dialog');
        var input = document.getElementById('cmd-input');
        var results = document.getElementById('cmd-results');
        var timer = null;

        function openSearch() {
            if (!dlg) return;
            dlg.showModal();
            input.value = '';
            results.innerHTML = '<div class="cmd-empty">输入关键词，回车打开第一条</div>';
            setTimeout(function () { input.focus(); }, 20);
        }

        document.querySelectorAll('[data-cmd-open]').forEach(function (b) {
            b.addEventListener('click', openSearch);
        });

        document.addEventListener('keydown', function (e) {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                openSearch();
            }
        });

        function render(groups) {
            if (!groups || !groups.length) {
                results.innerHTML = '<div class="cmd-empty">没有匹配结果</div>';
                return;
            }
            results.innerHTML = groups.map(function (group) {
                return '<div class="cmd-group"><div class="cmd-group-name">' + group.name + '</div>' +
                    group.items.map(function (item) {
                        return '<a class="cmd-item" href="' + item.url + '">' +
                            '<span>' + item.label + '</span><em>' + item.hint + '</em></a>';
                    }).join('') + '</div>';
            }).join('');
        }

        if (input) {
            input.addEventListener('input', function () {
                var q = input.value.trim();
                clearTimeout(timer);
                if (!q) { results.innerHTML = '<div class="cmd-empty">输入关键词试试</div>'; return; }
                timer = setTimeout(function () {
                    fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.json(); })
                        .then(function (data) { render(data.groups); })
                        .catch(function () { results.innerHTML = '<div class="cmd-empty">搜索失败，请重试</div>'; });
                }, 180);
            });

            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    var first = results.querySelector('.cmd-item');
                    if (first) { e.preventDefault(); window.location.href = first.getAttribute('href'); }
                }
            });
        }

        // 批量操作：勾选后显示操作条，全选/反选
        var master = document.querySelector('[data-bulk-master]');
        var boxes = Array.prototype.slice.call(document.querySelectorAll('[data-bulk-item]'));
        var bar = document.querySelector('[data-bulk-bar]');
        var countEl = document.querySelector('[data-bulk-count]');

        function refresh() {
            var checked = boxes.filter(function (b) { return b.checked; });
            if (countEl) countEl.textContent = checked.length;
            if (bar) bar.hidden = checked.length === 0;
            if (master) master.checked = checked.length > 0 && checked.length === boxes.length;
        }

        if (master) {
            master.addEventListener('change', function () {
                boxes.forEach(function (b) { b.checked = master.checked; });
                refresh();
            });
        }

        boxes.forEach(function (b) { b.addEventListener('change', refresh); });
        refresh();
    });
})();
