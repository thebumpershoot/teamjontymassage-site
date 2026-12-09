{
  const top = document.getElementById('top');
  if (top) { const onScroll = () => top.classList.toggle('solid', window.scrollY > 40); window.addEventListener('scroll', onScroll, {passive: true}); onScroll(); }
  const yr = document.getElementById('yr'); if (yr) yr.textContent = new Date().getFullYear();
}
