/* Booklet reader: page turning (buttons, arrow keys, swipe), font size, print. */
(function () {
  const book = document.getElementById('book'); if (!book) return;
  const leaves = [...book.querySelectorAll('.leaf')], prev = document.getElementById('prevBtn'), next = document.getElementById('nextBtn'), label = document.getElementById('pageLabel');
  let i = 0;
  const go = n => {
    i = Math.max(0, Math.min(leaves.length - 1, n));
    leaves.forEach((l, k) => l.hidden = k !== i);
    prev.disabled = i === 0; next.disabled = i === leaves.length - 1;
    label.textContent = 'Page ' + (i + 1) + ' of ' + leaves.length;
  };
  prev.onclick = () => go(i - 1); next.onclick = () => go(i + 1); go(0);
  document.addEventListener('keydown', e => { if (/INPUT|TEXTAREA|SELECT/.test(e.target.tagName)) return; if (e.key === 'ArrowLeft') go(i - 1); if (e.key === 'ArrowRight') go(i + 1); });
  let x0 = null;
  book.addEventListener('touchstart', e => x0 = e.touches[0].clientX, { passive: true });
  book.addEventListener('touchend', e => { if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 50) go(i + (dx < 0 ? 1 : -1)); x0 = null; });

  let fs = 18; try { fs = parseInt(localStorage.getItem('lyricsFs'), 10) || 18; } catch (e) {}
  const apply = () => { book.style.setProperty('--fs', fs + 'px'); try { localStorage.setItem('lyricsFs', fs); } catch (e) {} };
  apply();
  document.getElementById('fsUp').onclick = () => { fs = Math.min(30, fs + 2); apply(); };
  document.getElementById('fsDown').onclick = () => { fs = Math.max(13, fs - 2); apply(); };
  document.getElementById('printBtn').onclick = () => window.print();
})();
