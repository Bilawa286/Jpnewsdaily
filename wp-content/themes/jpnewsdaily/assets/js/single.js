/**
 * JPニュースデイリー 記事詳細スクリプト
 * - コメントいいね（キャッシュされた件数を ajax で更新）
 */
(function () {
  'use strict';

  var cfg = window.jpndSingle || {};
  var ajaxUrl = cfg.ajaxUrl || '/wp-admin/admin-ajax.php';
  var storagePrefix = 'jpnd_liked_';
  var buttons = Array.prototype.slice.call(document.querySelectorAll('.jpnd-like-btn'));

  if (!buttons.length) {
    return;
  }

  function storageKey(id) {
    return storagePrefix + String(id);
  }

  function isLiked(id) {
    try {
      return window.localStorage.getItem(storageKey(id)) === '1';
    } catch (e) {
      return false;
    }
  }

  function markLiked(id) {
    try {
      window.localStorage.setItem(storageKey(id), '1');
    } catch (e) {}
  }

  function setCount(btn, count) {
    var el = btn.querySelector('.jpnd-like-count');
    if (el) {
      el.textContent = String(count);
    }
  }

  function markButtonLiked(btn) {
    btn.classList.add('is-liked');
    btn.disabled = true;
    btn.setAttribute('aria-pressed', 'true');
  }

  buttons.forEach(function (btn) {
    var id = btn.getAttribute('data-comment-id');
    if (id && isLiked(id)) {
      markButtonLiked(btn);
    }
  });

  var ids = buttons
    .map(function (btn) {
      return btn.getAttribute('data-comment-id');
    })
    .filter(function (id) {
      return !!id;
    });

  if (ids.length) {
    fetch(ajaxUrl + '?action=jpnd_comment_likes&comment_ids=' + encodeURIComponent(ids.join(',')), {
      credentials: 'same-origin',
      cache: 'no-store'
    })
      .then(function (res) {
        return res.json();
      })
      .then(function (json) {
        if (!json || !json.success || !json.data || !json.data.counts) {
          return;
        }
        buttons.forEach(function (btn) {
          var id = btn.getAttribute('data-comment-id');
          if (id && Object.prototype.hasOwnProperty.call(json.data.counts, id)) {
            setCount(btn, json.data.counts[id]);
          }
        });
      })
      .catch(function () {});
  }

  buttons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-comment-id');
      if (!id || btn.disabled || isLiked(id)) {
        return;
      }
      btn.disabled = true;

      var body = new FormData();
      body.append('action', 'jpnd_comment_like');
      body.append('comment_id', id);

      fetch(ajaxUrl, {
        method: 'POST',
        body: body,
        credentials: 'same-origin',
        cache: 'no-store'
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (json) {
          if (json && json.success && json.data && typeof json.data.likes !== 'undefined') {
            setCount(btn, json.data.likes);
            markLiked(id);
            markButtonLiked(btn);
            return;
          }
          btn.disabled = false;
        })
        .catch(function () {
          btn.disabled = false;
        });
    });
  });
})();
