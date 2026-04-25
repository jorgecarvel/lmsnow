    </main>
  </div><!-- end main-content -->
</div><!-- end app-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/lmsnow/js/app.js"></script>
<script src="/lmsnow/js/charts.js"></script>
<?= $extraScripts ?? '' ?>

<script>
// Update open incidents badge in sidebar
(async () => {
  const res = await API.get('/incidents?status=open&per_page=1');
  const el = document.getElementById('sidebar-open-count');
  if (el && res?.ok) {
    const cnt = res.data.pagination?.total || 0;
    el.textContent = cnt > 99 ? '99+' : cnt;
    if (!cnt) el.style.display = 'none';
  }
})();
</script>
</body>
</html>
