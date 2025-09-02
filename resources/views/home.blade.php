<head>
    <script src="service-worker.js" defer></script>
</head>

<div class="container mx-auto px-4 py-8">
<div class="max-w-md mx-auto bg-white rounded-lg shadow-md p-6">
<h1 class="text-2xl font-semibold text-center text-gray-800 mb-6">Notificação Push</h1>

    <div id="status-message" class="hidden p-4 rounded-md text-sm mb-4" role="alert"></div>

    @auth
        <p class="text-center text-gray-600 mb-6">Olá, {{ Auth::user()->name }}!</p>

        <button id="subscribe-button" class="w-full bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200">
            Ativar Notificações
        </button>

        <button id="send-button" class="w-full mt-4 bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200" disabled>
            Enviar Notificação
        </button>

    @endauth

    @guest
        <p class="text-center text-gray-600 mb-4">Você precisa estar logado para gerenciar notificações.</p>
        <div class="flex justify-center space-x-4">
            <a href="{{ route('login') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-lg transition duration-200">
                Login
            </a>
            <a href="{{ route('register') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-lg transition duration-200">
                Cadastro
            </a>
        </div>
    @endguest
</div>

</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const publicVapidKey = @json(config('webpush.vapid.public_key'));
    const subscribeButton = document.getElementById('subscribe-button');
    const sendButton = document.getElementById('send-button');
    const statusMessage = document.getElementById('status-message');

    const showMessage = (message, type = 'success') => {
        statusMessage.textContent = message;
        statusMessage.classList.remove('hidden', 'bg-red-100', 'text-red-700', 'bg-green-100', 'text-green-700');
        if (type === 'success') {
            statusMessage.classList.add('bg-green-100', 'text-green-700');
        } else {
            statusMessage.classList.add('bg-red-100', 'text-red-700');
        }
    };

    const urlB64ToUint8Array = (base64String) => {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding)
            .replace(/-/g, '+')
            .replace(/_/g, '/');

        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);

        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    };

    const subscribeToPush = async () => {
        try {
            const serviceWorker = await navigator.serviceWorker.ready;
            const pushSubscription = await serviceWorker.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlB64ToUint8Array(publicVapidKey),
            });

            const response = await fetch(@json(route('push.store')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                },
                body: JSON.stringify(pushSubscription),
            });

            if (response.ok) {
                showMessage('Inscrição para notificações realizada com sucesso!');
                sendButton.disabled = false;
            } else {
                const error = await response.json();
                showMessage('Erro ao salvar a inscrição: ' + (error.message || 'Desconhecido'), 'error');
            }
        } catch (error) {
            console.error('Falha na inscrição para notificações:', error);
            showMessage('Falha na inscrição para notificações.', 'error');
        }
    };

    const sendNotification = async () => {
        try {
            const response = await fetch(@json(route('push.send')), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': @json(csrf_token()),
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message: 'Teste de notificação' }),
            });

            const result = await response.json();
            if (response.ok) {
                showMessage(result.message);
            } else {
                showMessage(result.message || 'Erro ao enviar a notificação', 'error');
            }
        } catch (error) {
            console.error('Falha ao enviar a notificação:', error);
            showMessage('Falha ao enviar a notificação.', 'error');
        }
    };

    if ('serviceWorker' in navigator && 'PushManager' in window) {
        navigator.serviceWorker.register('/service-worker.js')
            .then(registration => {
                console.log('Service Worker registrado com sucesso:', registration);
                if (subscribeButton) {
                    subscribeButton.addEventListener('click', subscribeToPush);
                }
                if (sendButton) {
                    sendButton.addEventListener('click', sendNotification);
                }
            })
            .catch(error => {
                console.error('Falha no registro do Service Worker:', error);
                showMessage('O Service Worker não pôde ser registrado. Notificações não estão disponíveis.', 'error');
            });
    } else {
        if (subscribeButton) {
            subscribeButton.disabled = true;
            subscribeButton.textContent = 'Notificações não suportadas';
        }
        if (sendButton) {
            sendButton.disabled = true;
        }
        showMessage('Seu navegador não suporta Service Workers ou Push.', 'error');
    }
});
</script>
