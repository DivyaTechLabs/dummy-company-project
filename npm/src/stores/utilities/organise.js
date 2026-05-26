const makeCharGroups = tops => {
	const list = {};

	tops.forEach(store => {
		let char = store.title.substring(0, 1).toUpperCase();
		char = /^[A-Z]$/i.test(char) ? char : '#';

		if (!list[char]) list[char] = [];

		list[char].push(store);
	});

	const chars = Object.keys(list).sort();

	return chars.reduce((stack, char) => ({...stack, [char]: list[char]}), {});
};

const sortStores = items => {
	if (Array.isArray(items)) {
		items.sort((a, b) => a.title.localeCompare(b.title));
	} else {
		Object.keys(items).forEach(char => sortStores(items[char]));
	}
	return items;
};

const organise = items => sortStores(makeCharGroups(items));

export default organise
