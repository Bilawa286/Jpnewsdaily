/**
 * JPニュースデイリー フロントエンドスクリプト
 * - 注目ニュース自動再生カルーセル（Ken Burns アニメーション連動）
 * - フォトギャラリー拡大ライトボックス
 * - モバイルメニュー開閉
 * - 記事URLコピー＆100%日本語フォームバリデーション
 */
(function () {
  'use strict';

  // 1. 注目ニュース ヒーローカルーセル
  var carousel = document.getElementById('jpndHeroCarousel');
  if (carousel) {
    var slides = carousel.querySelectorAll('.jpnd-hero-slide');
    var dots = carousel.querySelectorAll('.jpnd-hero-dot');
    var prevBtn = carousel.querySelector('[data-hero-prev]');
    var nextBtn = carousel.querySelector('[data-hero-next]');
    var current = 0;
    var intervalMs = parseInt(carousel.getAttribute('data-autoplay') || '5500', 10);
    var timer = null;

    function goToSlide(index) {
      if (!slides.length) return;
      current = (index + slides.length) % slides.length;
      slides.forEach(function (slide, idx) {
        slide.classList.toggle('is-active', idx === current);
      });
      dots.forEach(function (dot, idx) {
        var active = idx === current;
        dot.classList.toggle('is-active', active);
        dot.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    }

    function startAutoplay() {
      stopAutoplay();
      if (slides.length > 1) {
        timer = window.setInterval(function () {
          goToSlide(current + 1);
        }, intervalMs);
      }
    }

    function stopAutoplay() {
      if (timer) {
        window.clearInterval(timer);
        timer = null;
      }
    }

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        goToSlide(current - 1);
        startAutoplay();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        goToSlide(current + 1);
        startAutoplay();
      });
    }

    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        var target = parseInt(dot.getAttribute('data-slide-to') || '0', 10);
        goToSlide(target);
        startAutoplay();
      });
    });

    carousel.addEventListener('mouseenter', stopAutoplay);
    carousel.addEventListener('mouseleave', startAutoplay);
    startAutoplay();
  }

  // 2. フォトギャラリー ライトボックス
  var lightbox = document.getElementById('jpndLightbox');
  var lbImg = document.getElementById('jpndLightboxImg');
  var lbTitle = document.getElementById('jpndLightboxTitle');
  var lbLink = document.getElementById('jpndLightboxLink');

  function openLightbox(img, title, url) {
    if (!lightbox || !lbImg || !lbTitle || !lbLink) return;
    lbImg.src = img;
    lbImg.alt = title;
    lbTitle.textContent = title;
    lbLink.href = url;
    lightbox.hidden = false;
    document.body.style.overflow = 'hidden';
  }

  function closeLightbox() {
    if (!lightbox) return;
    lightbox.hidden = true;
    document.body.style.overflow = '';
  }

  document.querySelectorAll('[data-lightbox-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      openLightbox(
        btn.getAttribute('data-img') || '',
        btn.getAttribute('data-title') || '',
        btn.getAttribute('data-url') || '#'
      );
    });
  });

  document.querySelectorAll('[data-lightbox-close]').forEach(function (el) {
    el.addEventListener('click', closeLightbox);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && lightbox && !lightbox.hidden) {
      closeLightbox();
    }
  });

  // 3. モバイルメニュー開閉
  var menuBtn = document.getElementById('jpndMenuToggle');
  var catNav = document.getElementById('jpndCategoryNav');
  if (menuBtn && catNav) {
    menuBtn.addEventListener('click', function () {
      var opened = catNav.classList.toggle('is-open');
      menuBtn.setAttribute('aria-expanded', opened ? 'true' : 'false');
      menuBtn.querySelector('span').textContent = opened ? '閉じる' : 'メニュー';
    });
  }

  // 4. 記事URLコピーボタン
  document.querySelectorAll('[data-copy-url]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var url = btn.getAttribute('data-copy-url') || window.location.href;
      var originalText = btn.textContent;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(function () {
          btn.textContent = 'リンクをコピーしました！';
          window.setTimeout(function () {
            btn.textContent = originalText;
          }, 2200);
        });
      }
    });
  });

  // 5. フォーム入力バリデーションメッセージを100%日本語化
  document.querySelectorAll('input[required], textarea[required]').forEach(function (field) {
    field.addEventListener('invalid', function () {
      if (field.validity.valueMissing) {
        field.setCustomValidity('この項目を入力してください。');
      } else if (field.validity.typeMismatch && field.type === 'email') {
        field.setCustomValidity('有効なメールアドレスを入力してください。');
      } else {
        field.setCustomValidity('入力内容をご確認ください。');
      }
    });
    field.addEventListener('input', function () {
      field.setCustomValidity('');
    });
  });
})();
