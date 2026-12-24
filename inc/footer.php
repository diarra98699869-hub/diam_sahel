<?php if (!empty($_SESSION['user'])): ?>
		</main>
	</div>
</div>
<div class="sidebar-backdrop" data-sidebar-close></div>
<?php else: ?>
</div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
	const sidebar = document.getElementById('appSidebar');
	const toggle = document.querySelector('.sidebar-toggle');
	const backdrop = document.querySelector('.sidebar-backdrop');
	if (!sidebar || !toggle || !backdrop) return;
	const closeSidebar = () => {
		sidebar.classList.remove('is-open');
		backdrop.classList.remove('is-visible');
		document.body.classList.remove('sidebar-open');
		toggle.setAttribute('aria-expanded', 'false');
	};
	toggle.addEventListener('click', () => {
		const isOpen = sidebar.classList.toggle('is-open');
		backdrop.classList.toggle('is-visible', isOpen);
		document.body.classList.toggle('sidebar-open', isOpen);
		toggle.setAttribute('aria-expanded', String(isOpen));
	});
	document.querySelectorAll('[data-sidebar-close]').forEach(el => el.addEventListener('click', closeSidebar));
	sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', closeSidebar));
	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && sidebar.classList.contains('is-open')) {
			closeSidebar();
		}
	});
})();
</script>
</body>
</html>
