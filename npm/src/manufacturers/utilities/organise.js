const makeCharGroups = tops => {
	const list = {};

	tops.forEach(mfr => {
		let char = mfr.title.substring(0, 1).toUpperCase();
		char = /^[A-Z]$/i.test(char) ? char : '#';

		if (!list[char]) list[char] = [];

		list[char].push(mfr);
	});

	const chars = Object.keys(list).sort();

	return chars.reduce((stack, char) => ({...stack, [char]: list[char]}), {});
};

const sortManufacturers = items => {
	if (Array.isArray(items)) {
		items.sort((a, b) => a.title.localeCompare(b.title));
	} else {
		Object.keys(items).forEach(char => sortManufacturers(items[char]));
	}
	return items;
};

const organise = items => sortManufacturers(makeCharGroups(items));

export default organise
