<footer>
    <div id="CurrentTime" style="text-align:center;"></div>
    <script>
        (function () {
            var el = document.getElementById('CurrentTime');
            function tick() { el.textContent = new Date().toLocaleString(); }
            tick();
            setInterval(tick, 1000);
        })();
    </script>
</footer>
