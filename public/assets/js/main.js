/* The Pit Gym — site behaviour (vanilla JS, no dependencies) */
(function () {
  'use strict';

  // Tell CSS that JS is available (so .reveal content is never hidden without JS)
  document.documentElement.classList.add('js');

  document.addEventListener('DOMContentLoaded', function () {
    // ---- Header: solid background after scrolling ----
    var header = document.querySelector('.site-header');
    function onScroll() {
      if (header) header.classList.toggle('is-scrolled', window.scrollY > 40);
    }
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    // ---- Mobile navigation toggle ----
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.querySelector('.nav');
    if (toggle && nav) {
      function setNav(open) {
        nav.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.style.overflow = open ? 'hidden' : '';
      }
      toggle.addEventListener('click', function () {
        setNav(!nav.classList.contains('is-open'));
      });
      nav.addEventListener('click', function (e) {
        if (e.target.tagName === 'A') setNav(false);
      });
      // Escape closes the drawer; resizing up to desktop resets it
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && nav.classList.contains('is-open')) {
          setNav(false);
          toggle.focus();
        }
      });
      window.addEventListener('resize', function () {
        if (window.innerWidth >= 960 && nav.classList.contains('is-open')) setNav(false);
      });
    }

    // ---- Testimonial strip: previous / next buttons (shown on phones and tablets only) ----
    var strip = document.querySelector('.strip');
    var prevBtn = document.querySelector('[data-strip-prev]');
    var nextBtn = document.querySelector('[data-strip-next]');
    if (strip && prevBtn && nextBtn) {
      var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      // Grey out a button when there is nothing more to scroll to in that direction
      function updateStripButtons() {
        var max = strip.scrollWidth - strip.clientWidth;
        prevBtn.disabled = strip.scrollLeft <= 2;
        nextBtn.disabled = strip.scrollLeft >= max - 2;
      }
      // Scroll by exactly one card (card width + the gap between cards)
      function moveStrip(direction) {
        var card = strip.firstElementChild;
        var gap = parseFloat(getComputedStyle(strip).columnGap) || 0;
        var step = card ? card.getBoundingClientRect().width + gap : strip.clientWidth;
        strip.scrollBy({ left: direction * step, behavior: reduceMotion ? 'auto' : 'smooth' });
      }
      prevBtn.addEventListener('click', function () { moveStrip(-1); });
      nextBtn.addEventListener('click', function () { moveStrip(1); });
      strip.addEventListener('scroll', updateStripButtons, { passive: true });
      window.addEventListener('resize', updateStripButtons);
      updateStripButtons();
    }

    // ---- Scroll reveal ----
    var items = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window)) {
      items.forEach(function (el) { el.classList.add('is-visible'); });
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        items.forEach(function (el) { io.observe(el); });
  });
})();