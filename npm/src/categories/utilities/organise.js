const makeTree = items => {
	const tops = [];
	const map = {};

	items.forEach(category => map[+category.id] = category);
	items.forEach(category => category.children = []);

	items.forEach(category => {
		const parentId = +category.parent_id;
		if (parentId === 1) {
			tops.push(category);
		} else if (map[parentId]) {
			map[parentId].children.push(category);
		}
	});

	return tops;
};

const makeCharGroups = tops => {
	const list = {};

	tops.forEach(category => {
		let char = category.title.substring(0, 1).toUpperCase();
		char = /^[A-Z]$/i.test(char) ? char : '#';

		if (!list[char]) list[char] = [];

		list[char].push(category);
	});

	const chars = Object.keys(list).sort();

	return chars.reduce((stack, char) => ({...stack, [char]: list[char]}), {});
};

const sortCategories = categories => {
	if (Array.isArray(categories)) {
		categories.sort((a, b) => a.title.localeCompare(b.title));
		categories.forEach(category => sortCategories(category.children));
	} else {
		Object.keys(categories).forEach(char => sortCategories(categories[char]));
	}
	return categories;
};

const organise = items => sortCategories(makeCharGroups(makeTree(items)));

export default organise
