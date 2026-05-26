const matchList = (categories, regex) => {
	return categories.map(category => {
		const children = matchList(category.children, regex)
		const match = children.some(child => child.match) || regex.test(category.title)

		return {...category, children, match}
	})
}

const filter = (sets, keyword) => {
	if (!keyword.length) return sets

	const matches = {}
	const regex = new RegExp(keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'i')

	Object.keys(sets).forEach(char => matches[char] = matchList(sets[char], regex))

	return matches
}

export default filter;
