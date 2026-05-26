import fs from "fs";
import path from "path";

// Function to move a file
const moveFile = (source, destination) => {
	fs.renameSync(source, destination);
	console.log(`Moved ${source} to ${destination}`);
};

// Function to move files based on source-destination mappings from JSON file
function moveFilesFromJSON(jsonFilePath) {
	// Read the JSON file
	fs.readFile(jsonFilePath, 'utf8', (err, data) => {
		if (err) {
			console.error('Error reading JSON file:', err);
			return;
		}

		try {
			// Parse JSON data
			const mappings = JSON.parse(data);

			// Iterate over each mapping
			mappings.forEach(mapping => {
				try {
					const sourcePath = path.resolve(mapping.source);
					const destinationPath = path.resolve(mapping.destination);
					moveFile(sourcePath, destinationPath);
				} catch (e) {
					console.log('File not found: ', mapping.source)
					// Ignore
				}
			});
		} catch (error) {
			console.error('Error parsing JSON:', error);
		}
	});
}

// Usage: JSON file path provided as argument
const map = process.argv[2];

if (!map) {
	console.error('Usage: node moveFiles.js <jsonMapFilePath>');
	process.exit(1);
}

moveFilesFromJSON(map);
