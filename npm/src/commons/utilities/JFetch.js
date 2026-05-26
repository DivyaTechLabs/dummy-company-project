const JFetch = (route) => {
	const token = Joomla.getOptions('csrf.token');
	const paths = Joomla.getOptions('system.paths', {});
	const root = paths.base || paths.root || '';

	return fetch(`${root}/${route}&${token}=1`)
		.then(r => {
			if (!r.ok) throw new Error('Network error');
			return r.json();
		})
		.then(resp => {
			if (!resp.success) throw new Error(resp.message);
			return Promise.resolve(resp)
		})
		.catch(e => {
			console.error('Response Error:', e);
		});

}

export {JFetch}
