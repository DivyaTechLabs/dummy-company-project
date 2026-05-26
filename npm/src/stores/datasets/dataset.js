import {writable} from 'svelte/store';
import {JFetch} from "../../commons/utilities/JFetch.js";

const dataset = writable(null);

window.addEventListener('load', () => {
	const route = 'index.php?option=com_sellacious&task=stores.getListAjax&format=json';

	JFetch(route).then(r => dataset.set(r.data))
})

export default dataset
