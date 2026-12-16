</div>
<?php
sale_render_active_ticker();
echo '<div class="sale-cal sale-cal--footer-wrap sale-cal__bleed">';
sale_render_site_footer();
echo '</div>';
wp_footer();
?>
</div></div>
<script>
(function(){var m=document.getElementById('st-spmenu'),b=document.querySelector('.st-menuBtn');
function set(o){m.hidden=!o;b.setAttribute('aria-expanded',o);document.documentElement.classList.toggle('st-menu-open',o);}
b.addEventListener('click',function(){set(m.hidden);});
m.addEventListener('click',function(e){if(e.target===m||e.target.closest('.st-closeBtn'))set(false);});})();
</script>
</body>
</html>
