// FileName: MultipleFiles/script.js
document.addEventListener('DOMContentLoaded', function() {
    // --- Global Utility Functions ---
    function htmlspecialchars(str) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return str.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    // Updated getFileIconClass to return specific class names for CSS targeting
    function getFileIconClass(fileName) {
        const extension = fileName.split('.').pop().toLowerCase();
        switch (extension) {
            case 'pdf': return 'pdf';
            case 'doc':
            case 'docx': return 'doc'; // Use 'doc' for both doc and docx
            case 'xls':
            case 'xlsx': return 'xls'; // Use 'xls' for both xls and xlsx
            case 'ppt':
            case 'pptx': return 'ppt'; // Use 'ppt' for both ppt and pptx
            case 'jpg':
            case 'jpeg':
            case 'png':
            case 'gif':
            case 'bmp':
            case 'tiff':
            case 'webp': return 'jpg'; // Use 'jpg' for all image types
            case 'zip':
            case 'rar':
            case '7z': return 'zip';
            case 'txt': return 'txt';
            case 'exe': return 'exe';
            case 'apk': return 'apk';
            case 'mp4':
            case 'avi':
            case 'mov':
            case 'wmv':
            case 'flv':
            case 'mkv': return 'video'; // Generic video icon class
            case 'mp3':
            case 'wav':
            case 'flac':
            case 'aac':
            case 'ogg': return 'audio'; // Generic audio icon class
            case 'html': return 'html';
            case 'css': return 'css';
            case 'js': return 'js';
            case 'php': return 'php';
            case 'py': return 'py';
            case 'java': return 'java';
            case 'json': return 'json';
            case 'xml': return 'xml';
            case 'md': return 'md';
            case 'c': return 'c';
            case 'cpp': return 'cpp';
            case 'cs': return 'cs';
            case 'go': return 'go';
            case 'rb': return 'rb';
            case 'swift': return 'swift';
            case 'ts': return 'ts';
            case 'vue': return 'vue';
            case 'react': return 'react';
            case 'angular': return 'angular';
            case 'sh': return 'sh';
            case 'bat': return 'bat';
            case 'yml':
            case 'yaml': return 'yml'; // Use 'yml' for both
            case 'ini': return 'ini';
            case 'log': return 'log';
            default: return 'default'; // Fallback for unknown types
        }
    }

    // Function to format date for display (consistent with PHP's strftime('%e %B %Y'))
    function formatDisplayDate(dateString) {
        const date = new Date(dateString);
        const options = { day: 'numeric', month: 'long', year: 'numeric' };
        // Use toLocaleDateString with 'id-ID' for Indonesian month names
        return date.toLocaleDateString('id-ID', options);
    }

    // Function to format date and time for display (consistent with PHP's date('d M Y H:i:s'))
    function formatDateTime(dateString) {
        const date = new Date(dateString);
        const day = String(date.getDate()).padStart(2, '0');
        const month = date.toLocaleString('en-US', { month: 'short' });
        const year = date.getFullYear();
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        return `${day} ${month} ${year} ${hours}:${minutes}`;
    }

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    // --- Common Filter/Sort Logic ---
    const searchInput = document.getElementById('searchInput');
    const jenisFileFilterBtn = document.getElementById('jenisFileFilterBtn');
    const jenisFileDropdown = document.getElementById('jenisFileDropdown');
    const rilisanFilterBtn = document.getElementById('rilisanFilterBtn');
    const rilisanDropdown = document.getElementById('rilisanDropdown');
    const urutkanFilterBtn = document.getElementById('urutkanFilterBtn');
    const urutkanDropdown = document.getElementById('urutkanDropdown');

    let currentFilters = {
        jenis: 'all',
        rilisan: 'all',
        urutkan: 'default',
        search: ''
    };

    const codeExtensions = ['html', 'css', 'js', 'php', 'py', 'java', 'json', 'xml', 'md', 'c', 'cpp', 'cs', 'go', 'rb', 'swift', 'ts', 'vue', 'react', 'angular', 'sh', 'bat', 'yml', 'yaml', 'ini', 'log'];

    function toggleDropdown(dropdown) {
        if (dropdown) dropdown.classList.toggle('show');
    }

    function closeAllDropdowns(event) {
        if (jenisFileFilterBtn && jenisFileDropdown && !jenisFileFilterBtn.contains(event.target) && !jenisFileDropdown.contains(event.target)) {
            jenisFileDropdown.classList.remove('show');
        }
        if (rilisanFilterBtn && rilisanDropdown && !rilisanFilterBtn.contains(event.target) && !rilisanDropdown.contains(event.target)) {
            rilisanDropdown.classList.remove('show');
        }
        if (urutkanFilterBtn && urutkanDropdown && !urutkanFilterBtn.contains(event.target) && !urutkanDropdown.contains(event.target)) {
            urutkanDropdown.classList.remove('show');
        }
    }

    if (jenisFileFilterBtn) jenisFileFilterBtn.addEventListener('click', function(event) {
        event.stopPropagation();
        toggleDropdown(jenisFileDropdown);
        if (rilisanDropdown) rilisanDropdown.classList.remove('show');
        if (urutkanDropdown) urutkanDropdown.classList.remove('show');
    });

    if (rilisanFilterBtn) rilisanFilterBtn.addEventListener('click', function(event) {
        event.stopPropagation();
        toggleDropdown(rilisanDropdown);
        if (jenisFileDropdown) jenisFileDropdown.classList.remove('show');
        if (urutkanDropdown) urutkanDropdown.classList.remove('show');
    });

    if (urutkanFilterBtn) urutkanFilterBtn.addEventListener('click', function(event) {
        event.stopPropagation();
        toggleDropdown(urutkanDropdown);
        if (jenisFileDropdown) jenisFileDropdown.classList.remove('show');
        if (rilisanDropdown) rilisanDropdown.classList.remove('show');
    });

    document.body.addEventListener('click', closeAllDropdowns);

    document.querySelectorAll('.filter-dropdown-item').forEach(item => {
        item.addEventListener('click', function() {
            const filterType = this.dataset.filterType;
            const filterValue = this.dataset.filterValue;

            this.closest('.filter-dropdown').querySelectorAll('.filter-dropdown-item').forEach(sibling => {
                sibling.classList.remove('active');
            });
            this.classList.add('active');

            currentFilters[filterType] = filterValue;
            applyFiltersAndSort();
            this.closest('.filter-dropdown').classList.remove('show');
        });
    });

    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            currentFilters.search = this.value;
            applyFiltersAndSort();
        });
    }

    function applyFiltersAndSort() {
        let dataToFilter = [];
        let renderFunction;
        let isFileManagerPage = false;
        let originalData = []; // To hold the original data for sorting

        // Determine which data source and render function to use
        if (typeof allFilesDataFM !== 'undefined' && document.getElementById('fileManagerTableBody')) {
            originalData = [...allFilesDataFM]; // Use a copy of original data
            dataToFilter = [...allFilesDataFM];
            renderFunction = renderFileManagerTable;
            isFileManagerPage = true;
        } else if (typeof allFilesData !== 'undefined' && document.getElementById('fileTableBody')) {
            originalData = [...allFilesData]; // Use a copy of original data
            dataToFilter = [...allFilesData];
            renderFunction = renderIndexTable;
            isFileManagerPage = false;
        } else {
            return; // No relevant data or table found
        }

        let filteredData = dataToFilter.filter(item => {
            const matchesSearch = item.name.toLowerCase().includes(currentFilters.search.toLowerCase());

            // Handle folder type specifically for file_manager.php
            if (isFileManagerPage && item.type === 'folder') {
                // If 'jenis' filter is 'all' or 'folder', include folders. Otherwise, exclude.
                // Folders don't have extensions, so we check type directly.
                return matchesSearch && (currentFilters.jenis === 'all' || currentFilters.jenis === 'folder');
            }
            // For files (both index.php and file_manager.php)
            const ext = item.extension ? item.extension.toLowerCase() : item.ext ? item.ext.toLowerCase() : ''; // Use item.extension for file_manager, item.ext for index
            const matchesJenis = currentFilters.jenis === 'all' ||
                                 (currentFilters.jenis === 'dokumen' && ['doc', 'docx', 'pdf', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'].includes(ext)) ||
                                 (currentFilters.jenis === 'gambar' && ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'tiff', 'webp'].includes(ext)) ||
                                 (currentFilters.jenis === 'kode' && codeExtensions.includes(ext)) ||
                                 (currentFilters.jenis === 'video' && ['mp4', 'avi', 'mov', 'wmv', 'flv', 'mkv'].includes(ext)) ||
                                 (currentFilters.jenis === 'audio' && ['mp3', 'wav', 'flac', 'aac', 'ogg'].includes(ext));
            return matchesSearch && matchesJenis;
        });

        // Apply Release Filter
        if (currentFilters.rilisan === 'terbaru') {
            // Sort by last_modified for file_manager, by date for index
            filteredData.sort((a, b) => {
                const dateA = new Date(isFileManagerPage ? a.last_modified : a.date);
                const dateB = new Date(isFileManagerPage ? b.last_modified : b.date);
                return dateB - dateA; // Descending order for 'terbaru'
            });
        } else if (currentFilters.rilisan === 'terlama') {
            // Sort by last_modified for file_manager, by date for index
            filteredData.sort((a, b) => {
                const dateA = new Date(isFileManagerPage ? a.last_modified : a.date);
                const dateB = new Date(isFileManagerPage ? b.last_modified : b.date);
                return dateA - dateB; // Ascending order for 'terlama'
            });
        }

        // Apply Sort Order
        if (currentFilters.urutkan === 'az') {
            filteredData.sort((a, b) => a.name.localeCompare(b.name));
        } else if (currentFilters.urutkan === 'za') {
            filteredData.sort((a, b) => b.name.localeCompare(a.name));
        } else if (currentFilters.urutkan === 'default') {
            // Default sorting: folders first, then files, both alphabetically
            if (isFileManagerPage) {
                // Re-sort to ensure folders are always at the top for default
                filteredData.sort((a, b) => {
                    if (a.type === 'folder' && b.type !== 'folder') {
                        return -1;
                    }
                    if (a.type !== 'folder' && b.type === 'folder') {
                        return 1;
                    }
                    // If both are same type, sort alphabetically
                    return a.name.localeCompare(b.name);
                });
            }
            // For index.php, default is usually by date or ID, which is handled by initial PHP query
            // If no specific sort is applied, it retains the order from PHP.
        }

        renderFunction(filteredData);
    }

    // --- Render Functions for Each Page ---

    // For index.php
    const fileTableBody = document.getElementById('fileTableBody');
    function renderIndexTable(filesToRender) {
        if (!fileTableBody) return;

        fileTableBody.innerHTML = '';
        if (filesToRender.length === 0) {
            fileTableBody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 20px;">Tidak ada file yang ditemukan.</td></tr>';
            return;
        }

        filesToRender.forEach((file, index) => {
            const row = document.createElement('tr');
            row.dataset.fileId = file.id;
            const iconClass = getFileIconClass(file.name); // Get specific icon class
            row.innerHTML = `
                <td><input type="checkbox" class="file-checkbox" data-file-id="${file.id}"></td>
                <td>${index + 1}</td>
                <td class="nama-file">
                    <div class="file-name-cell-content">
                        <i class="index-table-icon fas fa-file ${iconClass}"></i>
                        <span>${htmlspecialchars(file.name)}</span>
                    </div>
                </td>
                <td>${formatDisplayDate(file.date)}</td>
                <td>${file.ext.toUpperCase()}</td>
                <td>
                    <button class="btn-view" onclick="window.open('view.php?id=${file.id}', '_blank');">
                        <i class="fas fa-eye"></i>
                    </button>
                </td>
                <td>
                    <button class="btn-download-index" data-file-path="${file.path}" data-file-name="${file.name}" data-file-size="${file.size}">
                        <i class="fas fa-download"></i>
                    </button>
                    <button class="btn-edit-index" data-file-id="${file.id}" data-file-name="${file.name}">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-delete-index" data-file-id="${file.id}" data-file-name="${file.name}">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            fileTableBody.appendChild(row);
        });
        attachActionListenersIndex();
    }

    // For file_manager.php
    const fileManagerTableBody = document.getElementById('fileManagerTableBody');
    function renderFileManagerTable(data) {
        if (!fileManagerTableBody) return;

        fileManagerTableBody.innerHTML = '';

        // Add ".." (parent folder) if not in root
        // Check if currentFMPath is defined and not empty
        if (typeof currentFMPath !== 'undefined' && currentFMPath !== '') {
            const parentPath = currentFMPath.substring(0, currentFMPath.lastIndexOf('/'));
            const parentRow = `
                <tr>
                    <td>
                        <div class="file-name-cell-content">
                            <i class="file-manager-table-icon fas fa-folder"></i>
                            <a href="file_manager.php?path=${encodeURIComponent(parentPath)}">..</a>
                        </div>
                    </td>
                    <td>Folder Induk</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            `;
            fileManagerTableBody.insertAdjacentHTML('beforeend', parentRow);
        }

        if (data.length === 0) {
            fileManagerTableBody.innerHTML += `
                <tr>
                    <td colspan="5" style="text-align: center; padding: 20px;">Tidak ada folder atau file yang cocok.</td>
                </tr>
            `;
            return;
        }

        data.forEach(item => {
            let iconClass = item.type === 'folder' ? 'folder' : getFileIconClass(item.name);
            // No need for specific 'code' class here, getFileIconClass already returns specific extension class
            // The CSS will handle mapping these classes to the correct Font Awesome icon and color.

            const linkHref = item.type === 'folder'
                ? `file_manager.php?path=${encodeURIComponent(currentFMPath + '/' + item.name).replace(/%2F/g, '/')}`
                : '#'; // For files, link is not direct navigation

            const row = `
                <tr data-item-name="${htmlspecialchars(item.name)}" data-item-type="${htmlspecialchars(item.type)}" data-item-path="${htmlspecialchars(item.full_path)}" data-item-modified="${htmlspecialchars(item.last_modified)}" data-item-size="${htmlspecialchars(item.size)}" data-item-extension="${htmlspecialchars(item.extension)}">
                    <td>
                        <div class="file-name-cell-content">
                            <i class="file-manager-table-icon fas fa-${item.type === 'folder' ? 'folder' : 'file'} ${iconClass}"></i>
                            ${item.type === 'folder' ? `<a href="${linkHref}">${htmlspecialchars(item.name)}</a>` : `<span>${htmlspecialchars(item.name)}</span>`}
                        </div>
                    </td>
                    <td>${item.type === 'folder' ? 'Folder' : item.extension.toUpperCase()}</td>
                    <td>${htmlspecialchars(item.size)}</td>
                    <td>${formatDateTime(item.last_modified)}</td>
                    <td>
                        ${item.type === 'file' ? `
                            <button class="btn-download" data-file-path="uploads/${htmlspecialchars(item.full_path)}" data-file-name="${htmlspecialchars(item.name)}" data-file-size="${item.size}">
                                <i class="fas fa-download"></i>
                            </button>
                        ` : ''}
                        <button class="btn-copy" data-item-type="${htmlspecialchars(item.type)}" data-item-path="${htmlspecialchars(item.full_path)}" data-item-name="${htmlspecialchars(item.name)}">
                            <i class="fa-solid fa-copy"></i>
                        </button>
                        <button class="btn-edit" data-item-type="${htmlspecialchars(item.type)}" data-item-path="${htmlspecialchars(item.full_path)}" data-item-name="${htmlspecialchars(item.name)}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-delete" data-item-type="${htmlspecialchars(item.type)}" data-item-path="${htmlspecialchars(item.full_path)}" data-item-name="${htmlspecialchars(item.name)}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            fileManagerTableBody.insertAdjacentHTML('beforeend', row);
        });
        attachActionListenersFileManager(); // Re-attach listeners for file_manager.php
    }


    // --- Initial Render based on Page ---
    // Check if allFilesDataFM is defined (meaning we are on file_manager.php)
    if (typeof allFilesDataFM !== 'undefined' && fileManagerTableBody) {
        // Initialize currentFMPath if it's not already set by PHP (e.g., for root)
        if (typeof currentFMPath === 'undefined') {
            window.currentFMPath = ''; // Define it globally if not already
        }
        applyFiltersAndSort(); // Initial render for file_manager.php
    } else if (typeof allFilesData !== 'undefined' && fileTableBody) {
        applyFiltersAndSort(); // Initial render for index.php
    }


    // --- Popup Logic (Common for both pages, but with specific IDs) ---
    const uploadPopupOverlayIndex = document.getElementById('uploadPopupOverlayIndex');
    const editPopupOverlayIndex = document.getElementById('editPopupOverlayIndex');
    const deletePopupOverlayIndex = document.getElementById('deletePopupOverlayIndex');
    const downloadPopupOverlayIndex = document.getElementById('downloadPopupOverlayIndex');

    // File Manager specific popups
    const createFolderPopupOverlay = document.querySelector('.create-folder-popup-overlay');
    const renamePopupOverlay = document.querySelector('.rename-popup-overlay');
    const deleteItemPopupOverlay = document.querySelector('.delete-item-popup-overlay');
    const copyPopupOverlay = document.querySelector('.copy-popup-overlay');

    // NEW: File Manager Upload Popup elements
    const uploadPopupOverlayFM = document.getElementById('uploadPopupOverlayFM');
    const browseButtonFM = document.getElementById('browseButtonFM');
    const fileInputFM = document.getElementById('fileInputFM');
    const dropAreaFM = document.getElementById('dropAreaFM');
    const fileListContainerFM = document.getElementById('fileListContainerFM');
    const noFilesSelectedTextFM = document.getElementById('noFilesSelectedTextFM');
    const uploadFilesButtonFM = document.getElementById('uploadFilesButtonFM');
    let selectedFilesFM = []; // Array to hold files for FM upload

    // Close popups when clicking on the close button
    document.querySelectorAll('.close-popup').forEach(button => {
        button.addEventListener('click', function() {
            if (uploadPopupOverlayIndex) uploadPopupOverlayIndex.classList.remove('show');
            if (editPopupOverlayIndex) editPopupOverlayIndex.classList.remove('show');
            if (deletePopupOverlayIndex) deletePopupOverlayIndex.classList.remove('show');
            if (downloadPopupOverlayIndex) downloadPopupOverlayIndex.classList.remove('show');
            if (createFolderPopupOverlay) createFolderPopupOverlay.classList.remove('show');
            if (renamePopupOverlay) renamePopupOverlay.classList.remove('show');
            if (deleteItemPopupOverlay) deleteItemPopupOverlay.classList.remove('show');
            if (copyPopupOverlay) copyPopupOverlay.classList.remove('show');
            if (uploadPopupOverlayFM) uploadPopupOverlayFM.classList.remove('show'); // NEW
        });
    });

    // Close popups when clicking outside
    if (uploadPopupOverlayIndex) uploadPopupOverlayIndex.addEventListener('click', function(e) {
        if (e.target === uploadPopupOverlayIndex) window.closeUploadPopupIndex();
    });
    if (editPopupOverlayIndex) editPopupOverlayIndex.addEventListener('click', function(e) {
        if (e.target === editPopupOverlayIndex) window.closeEditPopupIndex();
    });
    if (deletePopupOverlayIndex) deletePopupOverlayIndex.addEventListener('click', function(e) {
        if (e.target === deletePopupOverlayIndex) window.closeDeletePopupIndex();
    });
    if (downloadPopupOverlayIndex) downloadPopupOverlayIndex.addEventListener('click', function(e) {
        if (e.target === downloadPopupOverlayIndex) window.closeDownloadPopupIndex();
    });
    if (createFolderPopupOverlay) createFolderPopupOverlay.addEventListener('click', function(e) {
        if (e.target === createFolderPopupOverlay) window.closeCreateFolderPopup();
    });
    if (renamePopupOverlay) renamePopupOverlay.addEventListener('click', function(e) {
        if (e.target === renamePopupOverlay) window.closeRenamePopup();
    });
    if (deleteItemPopupOverlay) deleteItemPopupOverlay.addEventListener('click', function(e) {
        if (e.target === deleteItemPopupOverlay) window.closeDeleteItemPopup();
    });
    if (copyPopupOverlay) copyPopupOverlay.addEventListener('click', function(e) {
        if (e.target === copyPopupOverlay) window.closeCopyPopup();
    });
    if (uploadPopupOverlayFM) uploadPopupOverlayFM.addEventListener('click', function(e) { // NEW
        if (e.target === uploadPopupOverlayFM) window.closeUploadPopupFM();
    });


    // --- Upload Popup for index.php ---
    const browseButtonIndex = document.getElementById('browseButtonIndex');
    const fileInputIndex = document.getElementById('fileInputIndex');
    const dropAreaIndex = document.getElementById('dropAreaIndex');
    const fileListContainerIndex = document.getElementById('fileListContainerIndex');
    const noFilesSelectedTextIndex = document.getElementById('noFilesSelectedTextIndex');
    let selectedFilesIndex = [];

    window.openUploadPopupIndex = function() {
        if (uploadPopupOverlayIndex) {
            uploadPopupOverlayIndex.classList.add('show');
            selectedFilesIndex = []; // Reset files
            updateFileListDisplayIndex();
        }
    }

    window.closeUploadPopupIndex = function() {
        if (uploadPopupOverlayIndex) uploadPopupOverlayIndex.classList.remove('show');
    }

    if (browseButtonIndex) browseButtonIndex.addEventListener('click', () => fileInputIndex.click());
    if (fileInputIndex) fileInputIndex.addEventListener('change', handleFilesIndex);

    if (dropAreaIndex) {
        dropAreaIndex.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropAreaIndex.classList.add('highlight');
        });
        dropAreaIndex.addEventListener('dragleave', () => {
            dropAreaIndex.classList.remove('highlight');
        });
        dropAreaIndex.addEventListener('drop', (e) => {
            e.preventDefault();
            dropAreaIndex.classList.remove('highlight');
            handleFilesIndex(e);
        });
    }

    function handleFilesIndex(event) {
        const files = event.dataTransfer ? event.dataTransfer.files : event.target.files;
        for (let i = 0; i < files.length; i++) {
            selectedFilesIndex.push(files[i]);
        }
        updateFileListDisplayIndex();
        if (event.target) event.target.value = '';
    }

    function updateFileListDisplayIndex() {
        if (!fileListContainerIndex) return;
        fileListContainerIndex.innerHTML = '';
        if (selectedFilesIndex.length === 0) {
            if (noFilesSelectedTextIndex) noFilesSelectedTextIndex.style.display = 'block';
        } else {
            if (noFilesSelectedTextIndex) noFilesSelectedTextIndex.style.display = 'none';
            selectedFilesIndex.forEach((file, index) => {
                const fileItem = document.createElement('div');
                fileItem.classList.add('file-item');
                const iconClass = getFileIconClass(file.name); // Get specific icon class
                fileItem.innerHTML = `
                    <div class="file-info">
                        <i class="file-icon fas fa-file ${iconClass}"></i>
                        <span class="file-name">${htmlspecialchars(file.name)}</span>
                    </div>
                    <button class="remove-file" data-index="${index}">&times;</button>
                `;
                fileListContainerIndex.appendChild(fileItem);
            });
            document.querySelectorAll('#fileListContainerIndex .remove-file').forEach(button => {
                button.addEventListener('click', function() {
                    const indexToRemove = parseInt(this.dataset.index);
                    selectedFilesIndex.splice(indexToRemove, 1);
                    updateFileListDisplayIndex();
                });
            });
        }
    }

    const uploadFilesButtonIndex = document.getElementById('uploadFilesButtonIndex');
    if (uploadFilesButtonIndex) uploadFilesButtonIndex.addEventListener('click', function() {
        if (selectedFilesIndex.length === 0) {
            alert('Silakan pilih setidaknya satu file untuk diunggah.');
            return;
        }

        const formData = new FormData();
        selectedFilesIndex.forEach(file => {
            formData.append('files[]', file);
        });

        fetch('upload.php', { // Endpoint for index.php upload
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert('File berhasil diunggah: ' + data.message);
                window.closeUploadPopupIndex();
                location.reload();
            } else {
                alert('Gagal mengunggah file: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat mengunggah file.');
        });
    });

    // --- NEW: Upload Popup for file_manager.php ---
    window.openUploadPopupFM = function() {
        if (uploadPopupOverlayFM) {
            uploadPopupOverlayFM.classList.add('show');
            selectedFilesFM = []; // Reset files
            updateFileListDisplayFM();
        }
    }

    window.closeUploadPopupFM = function() {
        if (uploadPopupOverlayFM) uploadPopupOverlayFM.classList.remove('show');
    }

    if (browseButtonFM) browseButtonFM.addEventListener('click', () => fileInputFM.click());
    if (fileInputFM) fileInputFM.addEventListener('change', handleFilesFM);

    if (dropAreaFM) {
        dropAreaFM.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropAreaFM.classList.add('highlight');
        });
        dropAreaFM.addEventListener('dragleave', () => {
            dropAreaFM.classList.remove('highlight');
        });
        dropAreaFM.addEventListener('drop', (e) => {
            e.preventDefault();
            dropAreaFM.classList.remove('highlight');
            handleFilesFM(e);
        });
    }

    function handleFilesFM(event) {
        const files = event.dataTransfer ? event.dataTransfer.files : event.target.files;
        for (let i = 0; i < files.length; i++) {
            selectedFilesFM.push(files[i]);
        }
        updateFileListDisplayFM();
        if (event.target) event.target.value = '';
    }

    function updateFileListDisplayFM() {
        if (!fileListContainerFM) return;
        fileListContainerFM.innerHTML = '';
        if (selectedFilesFM.length === 0) {
            if (noFilesSelectedTextFM) noFilesSelectedTextFM.style.display = 'block';
        } else {
            if (noFilesSelectedTextFM) noFilesSelectedTextFM.style.display = 'none';
            selectedFilesFM.forEach((file, index) => {
                const fileItem = document.createElement('div');
                fileItem.classList.add('file-item');
                const iconClass = getFileIconClass(file.name); // Get specific icon class
                fileItem.innerHTML = `
                    <div class="file-info">
                        <i class="file-icon fas fa-file ${iconClass}"></i>
                        <span class="file-name">${htmlspecialchars(file.name)}</span>
                    </div>
                    <button class="remove-file" data-index="${index}">&times;</button>
                `;
                fileListContainerFM.appendChild(fileItem);
            });
            document.querySelectorAll('#fileListContainerFM .remove-file').forEach(button => {
                button.addEventListener('click', function() {
                    const indexToRemove = parseInt(this.dataset.index);
                    selectedFilesFM.splice(indexToRemove, 1);
                    updateFileListDisplayFM();
                });
            });
        }
    }

    if (uploadFilesButtonFM) uploadFilesButtonFM.addEventListener('click', function() {
        if (selectedFilesFM.length === 0) {
            alert('Silakan pilih setidaknya satu file untuk diunggah.');
            return;
        }

        const formData = new FormData();
        selectedFilesFM.forEach(file => {
            formData.append('files[]', file);
        });
        // Pass current path for file manager upload
        formData.append('currentPath', typeof currentFMPath !== 'undefined' ? currentFMPath : '');

        fetch('api/upload.php', { // Endpoint for file_manager.php upload
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert('File berhasil diunggah: ' + data.message);
                window.closeUploadPopupFM();
                location.reload();
            } else {
                alert('Gagal mengunggah file: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat mengunggah file.');
        });
    });


    // --- Edit Popup for index.php ---
    let currentEditFileIdIndex = null;
    const editFileNameInputIndex = document.getElementById('editFileNameInputIndex');
    const saveEditButtonIndex = document.getElementById('saveEditButtonIndex');

    window.openEditPopupIndex = function(fileId, fileName) {
        if (editPopupOverlayIndex) {
            currentEditFileIdIndex = fileId;
            if (editFileNameInputIndex) editFileNameInputIndex.value = fileName;
            editPopupOverlayIndex.classList.add('show');
        }
    }

    window.closeEditPopupIndex = function() {
        if (editPopupOverlayIndex) editPopupOverlayIndex.classList.remove('show');
        currentEditFileIdIndex = null;
        if (editFileNameInputIndex) editFileNameInputIndex.value = '';
    }

    if (saveEditButtonIndex) saveEditButtonIndex.addEventListener('click', function() {
        const newFileName = editFileNameInputIndex.value.trim();
        if (newFileName === '') {
            alert('Nama file tidak boleh kosong.');
            return;
        }

        fetch('edit.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                fileId: currentEditFileIdIndex,
                newFileName: newFileName
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Nama file berhasil diperbarui!');
                window.closeEditPopupIndex();
                location.reload();
            } else {
                alert('Gagal memperbarui nama file: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat memperbarui nama file.');
        });
    });

    // --- Delete Popup for index.php ---
    let currentDeleteFileIdIndex = null;
    const deleteFileNameIndex = document.getElementById('deleteFileNameIndex');
    const confirmDeleteButtonIndex = document.getElementById('confirmDeleteButtonIndex');
    const cancelDeleteButtonIndex = document.querySelector('#deletePopupOverlayIndex .cancel-delete');

    window.openDeletePopupIndex = function(fileId, fileName) {
        if (deletePopupOverlayIndex) {
            currentDeleteFileIdIndex = fileId;
            if (deleteFileNameIndex) deleteFileNameIndex.textContent = htmlspecialchars(fileName);
            deletePopupOverlayIndex.classList.add('show');
        }
    }

    window.closeDeletePopupIndex = function() {
        if (deletePopupOverlayIndex) deletePopupOverlayIndex.classList.remove('show');
        currentDeleteFileIdIndex = null;
        if (deleteFileNameIndex) deleteFileNameIndex.textContent = '';
    }

    if (confirmDeleteButtonIndex) confirmDeleteButtonIndex.addEventListener('click', function() {
        fetch('delete.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                fileId: currentDeleteFileIdIndex
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('File berhasil dihapus!');
                window.closeDeletePopupIndex();
                location.reload();
            } else {
                alert('Gagal menghapus file: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menghapus file.');
        });
    });

    if (cancelDeleteButtonIndex) cancelDeleteButtonIndex.addEventListener('click', window.closeDeletePopupIndex);


    // --- Download Popup for both pages ---
    let currentDownloadFilePath = null;
    let currentDownloadFileName = null;
    const downloadFileNameSpanIndex = document.getElementById('downloadFileNameIndex');
    const downloadFileSizeSpanIndex = document.getElementById('downloadFileSizeIndex');
    const downloadFilePathSpanIndex = document.getElementById('downloadFilePathIndex');
    const openAfterDownloadCheckboxIndex = document.getElementById('openAfterDownloadCheckboxIndex'); // This checkbox is only in index.php's download popup
    const startDownloadButtonIndex = document.getElementById('startDownloadButtonIndex');

    window.openDownloadPopupIndex = function(filePath, fileName, fileSize) {
        if (downloadPopupOverlayIndex) {
            currentDownloadFilePath = filePath;
            currentDownloadFileName = fileName;
            if (downloadFileNameSpanIndex) downloadFileNameSpanIndex.textContent = htmlspecialchars(fileName);
            if (downloadFileSizeSpanIndex) downloadFileSizeSpanIndex.textContent = formatFileSize(fileSize);
            if (downloadFilePathSpanIndex) downloadFilePathSpanIndex.textContent = htmlspecialchars(filePath);
            if (openAfterDownloadCheckboxIndex) openAfterDownloadCheckboxIndex.checked = false; // Reset checkbox
            downloadPopupOverlayIndex.classList.add('show');
        } else {
            // Fallback if popup not found (e.g., on a page without the popup HTML)
            const link = document.createElement('a');
            link.href = filePath;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }

    window.closeDownloadPopupIndex = function() {
        if (downloadPopupOverlayIndex) downloadPopupOverlayIndex.classList.remove('show');
        currentDownloadFilePath = null;
        currentDownloadFileName = null;
        if (downloadFileNameSpanIndex) downloadFileNameSpanIndex.textContent = '';
        if (downloadFileSizeSpanIndex) downloadFileSizeSpanIndex.textContent = '';
        if (downloadFilePathSpanIndex) downloadFilePathSpanIndex.textContent = '';
    }

    const cancelDownloadButtonIndex = document.querySelector('#downloadPopupOverlayIndex .cancel-download');
    if (cancelDownloadButtonIndex) cancelDownloadButtonIndex.addEventListener('click', window.closeDownloadPopupIndex);

    if (startDownloadButtonIndex) startDownloadButtonIndex.addEventListener('click', function() {
        if (currentDownloadFilePath) {
            const link = document.createElement('a');
            link.href = currentDownloadFilePath;
            link.download = currentDownloadFileName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.closeDownloadPopupIndex();

            if (openAfterDownloadCheckboxIndex && openAfterDownloadCheckboxIndex.checked) {
                alert('File akan diunduh. Silakan buka file secara manual setelah selesai.');
            }
        }
    });


    // --- Action Listeners for index.php ---
    function attachActionListenersIndex() {
        document.querySelectorAll('.btn-edit-index').forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                const fileId = this.dataset.fileId;
                const fileName = this.dataset.fileName;
                window.openEditPopupIndex(fileId, fileName);
            };
        });

        document.querySelectorAll('.btn-delete-index').forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                const fileId = this.dataset.fileId;
                const fileName = this.dataset.fileName;
                window.openDeletePopupIndex(fileId, fileName);
            };
        });

        document.querySelectorAll('.btn-download-index').forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                const filePath = this.dataset.filePath;
                const fileName = this.dataset.fileName;
                const fileSize = parseInt(this.dataset.fileSize);
                window.openDownloadPopupIndex(filePath, fileName, fileSize);
            };
        });

        const selectAllCheckbox = document.querySelector('.select-all-checkbox');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                const isChecked = this.checked;
                document.querySelectorAll('.file-checkbox').forEach(checkbox => {
                    checkbox.checked = isChecked;
                });
            });
        }
    }

    // --- Action Listeners for file_manager.php ---
    let currentItemType = null;
    let currentItemPath = null;
    let currentItemName = null;

    function attachActionListenersFileManager() {
        document.querySelectorAll('.file-manager-table-container .btn-edit').forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                const itemType = this.dataset.itemType;
                const itemPath = this.dataset.itemPath;
                const itemName = this.dataset.itemName;
                window.openRenamePopup(itemType, itemPath, itemName);
            };
        });

        document.querySelectorAll('.file-manager-table-container .btn-delete').forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                const itemType = this.dataset.itemType;
                const itemPath = this.dataset.itemPath;
                const itemName = this.dataset.itemName;
                window.openDeleteItemPopup(itemType, itemPath, itemName);
            };
        });

        document.querySelectorAll('.file-manager-table-container .btn-copy').forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                const itemType = this.dataset.itemType;
                const itemPath = this.dataset.itemPath;
                const itemName = this.dataset.itemName;
                window.openCopyPopup(itemType, itemPath, itemName);
            };
        });

        document.querySelectorAll('.file-manager-table-container .btn-download').forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                const filePath = button.dataset.filePath;
                const fileName = button.dataset.fileName;
                // For file_manager, filesize is already formatted string, need to parse it back to bytes for formatFileSize
                // Or, better, pass the raw bytes from PHP to JS for consistency.
                // For now, let's assume the dataset.fileSize is already in bytes for formatFileSize to work.
                // If it's a formatted string like "1.2 MB", you'd need a parseFileSize function.
                // Given the PHP code: filesize($currentAbsolutePath . '/' . $item['name']) is passed to data-file-size,
                // it should be raw bytes.
                const fileSize = parseInt(button.dataset.fileSize);
                window.openDownloadPopupIndex(filePath, fileName, fileSize);
            };
        });
    }


    // --- File Manager Specific Popup Functions (Made Global) ---
    const newFolderNameInput = document.getElementById('newFolderName');
    const confirmCreateFolderButton = document.getElementById('confirmCreateFolderButton');

    window.openCreateFolderPopup = function() {
        if (createFolderPopupOverlay) {
            createFolderPopupOverlay.classList.add('show');
            if (newFolderNameInput) newFolderNameInput.value = '';
            if (newFolderNameInput) newFolderNameInput.focus();
        }
    };

    window.closeCreateFolderPopup = function() {
        if (createFolderPopupOverlay) createFolderPopupOverlay.classList.remove('show');
    }

    if (confirmCreateFolderButton) confirmCreateFolderButton.addEventListener('click', function() {
        const folderName = newFolderNameInput.value.trim();
        if (folderName === '') {
            alert('Nama folder tidak boleh kosong.');
            return;
        }

        fetch('actions.php', { // Assuming actions.php handles create_folder
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=create_folder&folder_name=${encodeURIComponent(folderName)}&current_path=${encodeURIComponent(typeof currentFMPath !== 'undefined' ? currentFMPath : '')}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert(data.message);
                window.closeCreateFolderPopup();
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error creating folder:', error);
            alert('Terjadi kesalahan saat membuat folder.');
        });
    });

    // Rename Popup
    const renameItemTypeDisplay = document.getElementById('renameItemTypeDisplay');
    const renameItemNameInput = document.getElementById('renameItemName');
    const confirmRenameButton = document.getElementById('confirmRenameButton');

    window.openRenamePopup = function(type, path, name) {
        if (renamePopupOverlay) {
            currentItemType = type;
            currentItemPath = path;
            currentItemName = name;
            if (renameItemTypeDisplay) renameItemTypeDisplay.textContent = type === 'folder' ? 'Folder' : 'File';
            if (renameItemNameInput) renameItemNameInput.value = name;
            renamePopupOverlay.classList.add('show');
            if (renameItemNameInput) renameItemNameInput.focus();
        }
    }

    window.closeRenamePopup = function() {
        if (renamePopupOverlay) renamePopupOverlay.classList.remove('show');
        currentItemType = null;
        currentItemPath = null;
        currentItemName = null;
        if (renameItemTypeDisplay) renameItemTypeDisplay.textContent = '';
        if (renameItemNameInput) renameItemNameInput.value = '';
    }

    if (confirmRenameButton) confirmRenameButton.addEventListener('click', function() {
        const newName = renameItemNameInput.value.trim();
        if (newName === '') {
            alert('Nama baru tidak boleh kosong.');
            return;
        }

        fetch('actions.php', { // Assuming actions.php handles rename_item
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=rename_item&item_type=${encodeURIComponent(currentItemType)}&old_path=${encodeURIComponent(currentItemPath)}&new_name=${encodeURIComponent(newName)}&current_path=${encodeURIComponent(typeof currentFMPath !== 'undefined' ? currentFMPath : '')}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert(data.message);
                window.closeRenamePopup();
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error renaming item:', error);
            alert('Terjadi kesalahan saat mengganti nama.');
        });
    });

    // Delete Item Popup
    const deleteItemTypeDisplay = document.getElementById('deleteItemTypeDisplay');
    const deleteItemNameDisplay = document.getElementById('deleteItemNameDisplay');
    const confirmDeleteItemButton = document.getElementById('confirmDeleteItemButton');

    window.openDeleteItemPopup = function(type, path, name) {
        if (deleteItemPopupOverlay) {
            currentItemType = type;
            currentItemPath = path;
            currentItemName = name;
            if (deleteItemTypeDisplay) deleteItemTypeDisplay.textContent = type === 'folder' ? 'Folder' : 'File';
            if (deleteItemNameDisplay) deleteItemNameDisplay.textContent = name;
            deleteItemPopupOverlay.classList.add('show');
        }
    }

    window.closeDeleteItemPopup = function() {
        if (deleteItemPopupOverlay) deleteItemPopupOverlay.classList.remove('show');
        currentItemType = null;
        currentItemPath = null;
        currentItemName = null;
        if (deleteItemTypeDisplay) deleteItemTypeDisplay.textContent = '';
        if (deleteItemNameDisplay) deleteItemNameDisplay.textContent = '';
    }

    if (confirmDeleteItemButton) confirmDeleteItemButton.addEventListener('click', function() {
        fetch('actions.php', { // Assuming actions.php handles delete_item
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=delete_item&item_type=${encodeURIComponent(currentItemType)}&item_path=${encodeURIComponent(currentItemPath)}&current_path=${encodeURIComponent(typeof currentFMPath !== 'undefined' ? currentFMPath : '')}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert(data.message);
                window.closeDeleteItemPopup();
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menghapus.');
        });
    });

    // Copy Popup
    const copyItemTypeDisplay = document.getElementById('copyItemTypeDisplay');
    const copyItemNameDisplay = document.getElementById('copyItemNameDisplay');
    const copyNewNameInput = document.getElementById('copyNewName');
    const confirmCopyButton = document.getElementById('confirmCopyButton');

    window.openCopyPopup = function(itemType, itemPath, itemName) {
        if (copyPopupOverlay) {
            currentItemType = itemType;
            currentItemPath = itemPath;
            currentItemName = itemName;
            if (copyItemTypeDisplay) copyItemTypeDisplay.textContent = itemType === 'folder' ? 'Folder' : 'File';
            if (copyItemNameDisplay) copyItemNameDisplay.textContent = itemName;
            if (copyNewNameInput) copyNewNameInput.value = ''; // Clear previous input
            copyPopupOverlay.classList.add('show');
        }
    }

    window.closeCopyPopup = function() {
        if (copyPopupOverlay) copyPopupOverlay.classList.remove('show');
        currentItemType = null;
        currentItemPath = null;
        currentItemName = null;
        if (copyItemTypeDisplay) copyItemTypeDisplay.textContent = '';
        if (copyItemNameDisplay) copyItemNameDisplay.textContent = '';
        if (copyNewNameInput) copyNewNameInput.value = '';
    }

    if (confirmCopyButton) confirmCopyButton.addEventListener('click', function() {
        const newName = copyNewNameInput.value.trim() || currentItemName;

        fetch('actions.php', { // Assuming actions.php handles copy_item
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=copy_item&item_type=${encodeURIComponent(currentItemType)}&source_path=${encodeURIComponent(currentItemPath)}&destination_path=${encodeURIComponent(typeof currentFMPath !== 'undefined' ? currentFMPath : '')}&new_name=${encodeURIComponent(newName)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert('Berhasil menyalin!');
                window.closeCopyPopup();
                location.reload();
            } else {
                alert('Gagal menyalin: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error copying item:', error);
            alert('Terjadi kesalahan saat menyalin.');
        });
    });


    // --- Sidebar Menu Functions (Common) ---
    window.showAllFiles = function() {
        document.querySelectorAll('.menu-item').forEach(item => item.classList.remove('active'));
        document.querySelector('.menu-item:nth-child(2)').classList.add('active');
        window.location.href = 'index.php';
    };

    // openUploadPopupIndex is already global

    window.openFolder = function() {
        document.querySelectorAll('.menu-item').forEach(item => item.classList.remove('active'));
        document.querySelector('.menu-item:nth-child(4)').classList.add('active');
        window.location.href = 'file_manager.php';
    };

    window.openTrash = function() {
        document.querySelectorAll('.menu-item').forEach(item => item.classList.remove('active'));
        document.querySelector('.menu-item:nth-child(5)').classList.add('active');
        alert('Fitur Sampah belum diimplementasikan.');
    };

    window.openSettings = function() {
        document.querySelectorAll('.menu-item').forEach(item => item.classList.remove('active'));
        document.querySelector('.menu-item:nth-child(6)').classList.add('active');
        alert('Fitur Pengaturan belum diimplementasikan.');
    };

    window.logout = function() {
        document.querySelectorAll('.menu-item').forEach(item => item.classList.remove('active'));
        document.querySelector('.menu-item:nth-child(7)').classList.add('active');
        if (confirm('Apakah Anda yakin ingin keluar?')) {
            alert('Anda telah keluar.');
            // window.location.href = 'login.php';
        }
    };

    // --- Delete Selected Button (index.php only) ---
    const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');
    if (deleteSelectedBtn) deleteSelectedBtn.addEventListener('click', function() {
        const checkboxes = document.querySelectorAll('.file-checkbox:checked');

        if (checkboxes.length === 0) {
            alert('Pilih minimal satu file yang ingin dihapus!');
            return;
        }

        if (!confirm('Apakah Anda yakin ingin menghapus file yang dipilih?')) {
            return;
        }

        const selectedIds = Array.from(checkboxes).map(cb => cb.dataset.fileId);

        fetch('delete_selected.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ fileIds: selectedIds })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('File berhasil dihapus!');
                location.reload();
            } else {
                alert('Gagal menghapus file: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menghapus file.');
        });
    });

    // Initial attachment of listeners for index.php if on that page
    if (document.getElementById('fileTableBody')) {
        attachActionListenersIndex();
    }
    // Initial attachment of listeners for file_manager.php if on that page
    if (document.getElementById('fileManagerTableBody')) {
        attachActionListenersFileManager();
    }
});
