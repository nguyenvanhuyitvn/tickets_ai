<?php
// Footer template
?>
<footer style="background: #06040c; border-top: 1px solid rgba(255, 255, 255, 0.05); padding: 40px 5%; text-align: center; font-size: 0.9rem; color: var(--color-text-muted); margin-top: 60px; position: relative; z-index: 10;">
    <div style="max-width: 1200px; margin: auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
        <div style="text-align: left;">
            <h3 style="color: white; font-family: var(--font-heading); margin-bottom: 8px;">HarmonyTix</h3>
            <p>Hệ thống bán vé chương trình ca nhạc thông minh tích hợp AI.</p>
        </div>
        <div>
            <p>&copy; 2026 HarmonyTix Group. Phát triển bởi Nhóm Sinh Viên.</p>
            <p style="font-size: 0.8rem; margin-top: 4px; color: #666;">Công nghệ: PHP &bull; MySQL &bull; HTML5 &bull; CSS3 &bull; Vanilla JS &bull; Google Gemini AI</p>
        </div>
    </div>
</footer>

<!-- AI CHATBOT WIDGET -->
<button class="chatbot-trigger" id="chatbotTrigger" title="Trợ lý ảo AI HarmonyTix">
    <i class="fa-solid fa-robot"></i>
</button>

<div class="chatbot-container glass-panel" id="chatbotContainer">
    <div class="chat-header">
        <div class="chat-bot-profile">
            <div class="bot-avatar">AI</div>
            <div>
                <div class="bot-name">HarmonyTix Assistant</div>
                <div class="bot-status">Hoạt động</div>
            </div>
        </div>
        <button class="chat-close-btn" id="chatbotClose" title="Đóng chat">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    
    <div class="chat-messages" id="chatMessages">
        <div class="chat-message bot">
            Xin chào! Tôi là Trợ lý AI của HarmonyTix. Tôi có thể giúp gì cho bạn hôm nay?
        </div>
    </div>
    
    <div class="chat-input-area">
        <input type="text" class="chat-input-field" id="chatInput" placeholder="Nhập câu hỏi của bạn..." autocomplete="off">
        <button class="chat-send-btn" id="chatSend" title="Gửi tin nhắn">
            <i class="fa-solid fa-paper-plane"></i>
        </button>
    </div>
</div>

<!-- Load Script Chatbot -->
<script src="js/chatbot.js"></script>

</body>
</html>
