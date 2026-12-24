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
	// Swipe gauche pour fermer le drawer mobile
	let touchStartX = 0;
	sidebar.addEventListener('touchstart', (e) => { touchStartX = e.changedTouches[0].screenX; }, { passive: true });
	sidebar.addEventListener('touchend', (e) => {
		if (touchStartX - e.changedTouches[0].screenX > 60 && sidebar.classList.contains('is-open')) {
			closeSidebar();
		}
	}, { passive: true });
})();

// Transformation automatique des tableaux en cartes mobiles responsives (<= 767px)
(() => {
	document.querySelectorAll('.app-content table.table').forEach((table) => {
		const headers = Array.from(table.querySelectorAll('thead th')).map((th) => th.textContent.trim());
		if (!headers.length) return;
		table.classList.add('table-mobile-cards');
		table.querySelectorAll('tbody tr').forEach((tr) => {
			const cells = Array.from(tr.children);
			if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
				tr.classList.add('table-empty-row');
				return;
			}
			cells.forEach((td, idx) => {
				if (headers[idx] && !td.hasAttribute('data-label')) {
					td.setAttribute('data-label', headers[idx]);
				}
			});
		});
	});
})();
</script>
</body>
</html>
