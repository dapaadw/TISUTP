// Konfigurasi Axios Base URL
const api = axios.create({
    baseURL: 'http://127.0.0.1:8000/api',
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
    }
});

document.addEventListener("DOMContentLoaded", () => {
    fetchContainers();
});

async function fetchContainers() {
    try {
        const response = await api.get('/containers');
        renderTable(response.data);
        calculateTotal(response.data);
    } catch (error) {
        console.error("Gagal mengambil data", error);
    }
}

function renderTable(data) {
    const tableBody = document.getElementById('dataTable');
    tableBody.innerHTML = '';

    data.forEach(item => {
        const badgeClass = item.status === 'Active' ? 'bg-success' : 'bg-secondary';
        
        tableBody.innerHTML += `
            <tr>
                <td><strong>${item.container_id}</strong></td>
                <td>${item.waste_type}</td>
                <td>${item.weight_kg}</td>
                <td><span class="badge ${badgeClass}">${item.status}</span></td>
                <td>
                    ${item.status === 'Active' ? `<button class="btn btn-sm btn-warning" onclick="archiveContainer('${item.container_id}')">Archive</button>` : ''}
                    <button class="btn btn-sm btn-danger" onclick="deleteContainer('${item.container_id}')">Hapus</button>
                    <button class="btn btn-sm btn-info text-white" onclick="viewLogs('${item.container_id}')">Logs</button>
                </td>
            </tr>
        `;
    });
}

function calculateTotal(data) {
    const total = data.reduce((sum, item) => sum + parseFloat(item.weight_kg), 0);
    document.getElementById('totalWeight').innerText = total;
}

document.getElementById('containerForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    document.getElementById('err_container_id').innerText = '';
    document.getElementById('err_waste_type').innerText = '';
    document.getElementById('err_weight_kg').innerText = '';

    const payload = {
        container_id: document.getElementById('container_id').value,
        waste_type: document.getElementById('waste_type').value,
        weight_kg: document.getElementById('weight_kg').value
    };

    try {
        await api.post('/containers', payload);
        alert("Kontainer berhasil ditambahkan!");
        document.getElementById('containerForm').reset();
        fetchContainers();
    } catch (error) {
        if (error.response && error.response.status === 422) {
            const errors = error.response.data.errors;
            if (errors.container_id) document.getElementById('err_container_id').innerText = errors.container_id[0];
            if (errors.waste_type) document.getElementById('err_waste_type').innerText = errors.waste_type[0];
            if (errors.weight_kg) document.getElementById('err_weight_kg').innerText = errors.weight_kg[0];
        }
    }
});

async function archiveContainer(id) {
    try {
        await api.patch(`/containers/${id}/archive`);
        fetchContainers();
    } catch (error) {
        alert("Gagal mengarsipkan kontainer.");
    }
}


async function deleteContainer(id) {
    if (confirm(`Apakah Anda yakin ingin menghapus kontainer ${id}?`)) {
        try {
            await api.delete(`/containers/${id}`);
            fetchContainers();
        } catch (error) {
            alert("Gagal menghapus kontainer.");
        }
    }
}

async function viewLogs(id) {
    try {
        const response = await api.get(`/containers/${id}/logs`);
        const logs = response.data;
        let logText = `Log Perjalanan Kontainer ${id}:\n\n`;
        logs.forEach(log => {
            logText += `- [${log.timestamp}] ${log.location}: ${log.description}\n`;
        });
        alert(logText);
    } catch (error) {
        alert("Gagal mengambil log.");
    }
}