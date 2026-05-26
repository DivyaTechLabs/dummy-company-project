import {writable} from 'svelte/store';
import {JFetch} from "../../commons/utilities/JFetch.js";

const store = writable(null);

window.addEventListener('load', () => {
	const route = 'index.php?option=com_sellacious&task=manufacturers.getListAjax&format=json';

	JFetch(route).then(r => store.set(r.data))
})

export default store
