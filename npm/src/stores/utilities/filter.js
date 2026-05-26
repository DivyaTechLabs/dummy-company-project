const matchList = (items, regex) => items.map(store => ({...store, match: regex.test(store.title)}))

const filter = (sets, keyword) => {
	if (!keyword.length) return sets

	const matches = {}
	const regex = new RegExp(keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'i')

	Object.keys(sets).forEach(char => matches[char] = matchList(sets[char], regex))

	return matches
}

export default filter;
