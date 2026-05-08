{{-- Synchronous theme bootstrap. Runs before paint to eliminate the
     white-flash when navigating with dark mode active. --}}
<script>
  (function () {
    try {
      var t = localStorage.getItem('hra_theme');
      var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
      if (t === 'dark' || (!t && prefersDark)) {
        document.documentElement.classList.add('dark');
      }
    } catch (_) {}
  })();
</script>
<style>
    html        { background:#faf9f5; color:#1c1a16; }
    html.dark   { background:#1c1a16; color:#f4ede2; }
    [x-cloak]   { display:none !important; }
</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com?plugins=forms"></script>
<script>
  tailwind.config = {
    darkMode: 'class',
    theme: { extend: {
      fontFamily: {
        sans:  ['Inter','ui-sans-serif','system-ui','sans-serif'],
        serif: ['"Source Serif 4"','Charter','Georgia','serif'],
      },
      colors: {
        cream:{ 50:'#faf9f5', 100:'#f4ede2', 200:'#e8e3d6', 300:'#d6cdbb', 400:'#bbb09a' },
        ink:  { 600:'#4a4640', 700:'#36332d', 800:'#26241f', 900:'#1c1a16' },
        clay: { 50:'#fbf3ee', 100:'#f6e3d6', 500:'#cc7b5a', 600:'#b85730', 700:'#9a4422' },
        moss: { 500:'#6b7e4f', 600:'#586a40' },
      },
      boxShadow: {
        'soft':   '0 1px 2px 0 rgb(28 26 22 / 0.04), 0 4px 14px -4px rgb(28 26 22 / 0.08)',
        'lifted': '0 1px 2px 0 rgb(28 26 22 / 0.05), 0 12px 28px -8px rgb(28 26 22 / 0.12)',
      },
    } },
  };
</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
