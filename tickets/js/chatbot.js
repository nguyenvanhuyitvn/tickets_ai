document.addEventListener('DOMContentLoaded', () => {
    const trigger = document.getElementById('chatbotTrigger');
    const container = document.getElementById('chatbotContainer');
    const closeBtn = document.getElementById('chatbotClose');
    const input = document.getElementById('chatInput');
    const sendBtn = document.getElementById('chatSend');
    const messagesContainer = document.getElementById('chatMessages');

    if (!trigger || !container) return;

    // Toggle chat
    trigger.addEventListener('click', () => {
        container.classList.toggle('active');
        if (container.classList.contains('active')) {
            input.focus();
            scrollToBottom();
        }
    });

    closeBtn.addEventListener('click', () => {
        container.classList.remove('active');
    });

    // Send on click
    sendBtn.addEventListener('click', sendMessage);

    // Send on Enter
    input.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });

    function sendMessage() {
        const text = input.value.trim();
        if (!text) return;

        // Render user message
        appendMessage(text, 'user');
        input.value = '';
        input.focus();
        scrollToBottom();

        // Show typing indicator
        const typingId = showTypingIndicator();

        // Call backend API
        fetch('api/ai_chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: text })
        })
        .then(res => res.json())
        .then(data => {
            removeTypingIndicator(typingId);
            if (data.status === 'success') {
                typeOutMessage(data.reply, 'bot');
            } else {
                appendMessage('Có lỗi xảy ra khi kết nối trợ lý ảo. Vui lòng thử lại.', 'bot');
            }
        })
        .catch(err => {
            removeTypingIndicator(typingId);
            appendMessage('Không thể kết nối máy chủ. Vui lòng kiểm tra internet.', 'bot');
        });
    }

    function appendMessage(text, sender) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `chat-message ${sender}`;
        // Hỗ trợ hiển thị markdown cơ bản (như in đậm **, xuống dòng \n)
        msgDiv.innerHTML = formatMessageText(text);
        messagesContainer.appendChild(msgDiv);
        scrollToBottom();
    }

    // Hiệu ứng gõ chữ cho Bot
    function typeOutMessage(text, sender) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `chat-message ${sender}`;
        messagesContainer.appendChild(msgDiv);
        
        const formattedText = formatMessageText(text);
        
        // Để không làm hỏng thẻ HTML khi gõ từng ký tự, ta gán trực tiếp innerHTML 
        // nhưng chạy hiệu ứng fade in nhẹ hoặc gõ chữ an toàn.
        // Để đảm bảo định dạng HTML hiển thị đúng, ta sẽ hiện dần nội dung bằng opacity/css transition
        // hoặc gõ chữ từ text gốc. Để đơn giản và tối ưu, ta gõ chữ từ text gốc sau đó parse HTML,
        // hoặc chạy gõ chữ nhanh:
        let i = 0;
        msgDiv.innerHTML = "";
        
        // Tạo container tạm thời để chứa text thuần tuý
        const tempContainer = document.createElement('div');
        tempContainer.innerHTML = formattedText;
        
        // Sử dụng cách hiển thị dần nội dung HTML
        msgDiv.style.opacity = '0';
        msgDiv.style.transition = 'opacity 0.5s ease';
        msgDiv.innerHTML = formattedText;
        
        setTimeout(() => {
            msgDiv.style.opacity = '1';
            scrollToBottom();
        }, 50);
    }

    function showTypingIndicator() {
        const id = 'typing_' + Date.now();
        const indicator = document.createElement('div');
        indicator.className = 'chat-message bot typing-indicator';
        indicator.id = id;
        indicator.innerHTML = `
            <span style="display:inline-block; width:6px; height:6px; background:#aaa; border-radius:50%; margin:0 2px; animation: bounce 1.4s infinite both; animation-delay: -0.32s;"></span>
            <span style="display:inline-block; width:6px; height:6px; background:#aaa; border-radius:50%; margin:0 2px; animation: bounce 1.4s infinite both; animation-delay: -0.16s;"></span>
            <span style="display:inline-block; width:6px; height:6px; background:#aaa; border-radius:50%; margin:0 2px; animation: bounce 1.4s infinite both;"></span>
        `;
        
        // Định nghĩa CSS bounce nếu chưa có
        if (!document.getElementById('bounce-style')) {
            const style = document.createElement('style');
            style.id = 'bounce-style';
            style.innerHTML = `
                @keyframes bounce {
                    0%, 80%, 100% { transform: scale(0); }
                    40% { transform: scale(1.0); }
                }
            `;
            document.head.appendChild(style);
        }

        messagesContainer.appendChild(indicator);
        scrollToBottom();
        return id;
    }

    function removeTypingIndicator(id) {
        const indicator = document.getElementById(id);
        if (indicator) indicator.remove();
    }

    function scrollToBottom() {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    function formatMessageText(text) {
        // Thay thế ký tự xuống dòng
        let formatted = text.replace(/\n/g, '<br>');
        // Thay thế markdown in đậm **text** thành <strong>text</strong>
        formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        // Thay thế markdown danh sách * thành bullet
        formatted = formatted.replace(/^\s*\*\s(.*?)$/gm, '&bull; $1');
        return formatted;
    }
});
