window.addEventListener('paginated', function(e) {
	let page = e.detail.page;
	let crumb = document.querySelector('.breadcrumb-item:last-child > span[itemprop="name"]');
	let breadcrumb = document.querySelector('.breadcrumb');
	let isLastPageCrumb = crumb ? crumb.innerHTML.search(new RegExp(Joomla.JText._('JLIB_HTML_PAGE_CURRENT').replace('%s', '') + '[0-9]+$')) != -1 : false;

	if (page > 1) {
		let crumbText = Joomla.JText._('JLIB_HTML_PAGE_CURRENT').replace('%s', page);

		if (isLastPageCrumb) {
			crumb.innerHTML = crumbText;
		} else {
			let content = breadcrumb.querySelectorAll('.breadcrumb-item').length + 1;
			let newCrumb = '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" class="breadcrumb-item active"><span itemprop="name">' + crumbText + '</span><meta itemprop="position" content="' + content + '"></li>'

			breadcrumb.innerHTML += newCrumb;

			let allCrumbs = breadcrumb.querySelectorAll('.breadcrumb-item');
			let firstPageCrumb = allCrumbs[allCrumbs.length - 2];
			let firstPageUrl = new URL(window.location.href);

			firstPageUrl.searchParams.delete('page');

			firstPageCrumb.innerHTML = '<a itemprop="item" href="' + firstPageUrl.toString() + '" class="pathway"><span itemprop="name">' + firstPageCrumb.innerHTML + '</span></a>';
			firstPageCrumb.classList.remove('active');
		}
	} else if (page < 2 && isLastPageCrumb) {
		crumb.parentNode.remove();

		let firstPageCrumb = breadcrumb.querySelector('.breadcrumb-item:last-child');
		firstPageCrumb.innerHTML = breadcrumb.querySelector('.breadcrumb-item:last-child > .pathway').innerHTML;

		firstPageCrumb.classList.add('active');
	}
})
