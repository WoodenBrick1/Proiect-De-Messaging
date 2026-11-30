const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? ''
const privateRoomPasswords = new Map()

const postApi = async (data) => {
    const headers = { 'Content-Type': 'application/json' }
    if (csrfToken) {
        headers['X-CSRF-Token'] = csrfToken
    }

    const response = await fetch('../api.php', {
        method: 'POST',
        headers,
        body: JSON.stringify(data)
    })
    const result = await response.json()

    if (!response.ok) {
        throw new Error(result.error || 'The request could not be completed.')
    }

    return result
}

const appendMessage = (messageList, message) => {
    const paragraph = document.createElement('p')
    paragraph.className = 'message'

    const sender = document.createElement('strong')
    sender.textContent = `${message.user}:`

    const content = document.createElement('span')
    content.textContent = message.content ?? message.message

    paragraph.append(sender, document.createTextNode(' '), content)
    messageList.appendChild(paragraph)
}

window.addEventListener('DOMContentLoaded', () => {
    const privateToggle = document.querySelector('#create-room-form [name="private"]')
    const privatePasswordField = document.querySelector('.private-password-field')
    const newRoomPassword = document.querySelector('#new-room-password')

    if (privateToggle && privatePasswordField && newRoomPassword) {
        const updatePrivatePassword = () => {
            privatePasswordField.hidden = !privateToggle.checked
            newRoomPassword.required = privateToggle.checked
            if (!privateToggle.checked) {
                newRoomPassword.value = ''
            }
        }

        privateToggle.addEventListener('change', updatePrivatePassword)
        updatePrivatePassword()
    }

    const createRoomForm = document.querySelector('#create-room-form')
    createRoomForm?.addEventListener('submit', async (event) => {
        event.preventDefault()

        const formData = new FormData(createRoomForm)
        const feedback = createRoomForm.querySelector('.form-feedback')
        const isPrivate = formData.get('private') === 'on'
        const button = createRoomForm.querySelector('button[type="submit"]')
        feedback.textContent = ''
        button.disabled = true

        try {
            await postApi({
                action: 'create_room',
                name: formData.get('name'),
                private: isPrivate,
                password: isPrivate ? formData.get('password') : null
            })
            window.location.reload()
        } catch (error) {
            feedback.textContent = error.message
            button.disabled = false
        }
    })

    document.querySelectorAll('.chat-room').forEach((room) => {
        const roomButton = room.querySelector('.messages-button')
        const roomPanel = room.querySelector('.room-panel')
        const privateForm = room.querySelector('.private-room-form')
        const messages = room.querySelector('.messages')
        const messageList = room.querySelector('.message-list')

        roomButton.addEventListener('click', () => {
            roomPanel.hidden = !roomPanel.hidden
            roomButton.setAttribute('aria-expanded', String(!roomPanel.hidden))
        })

        privateForm?.addEventListener('submit', async (event) => {
            event.preventDefault()

            const password = new FormData(privateForm).get('password')
            const feedback = privateForm.querySelector('.room-error')
            const button = privateForm.querySelector('button[type="submit"]')
            feedback.textContent = ''
            button.disabled = true

            try {
                const result = await postApi({
                    action: 'read_room',
                    room_id: room.dataset.roomId,
                    password
                })

                privateRoomPasswords.set(room.dataset.roomId, password)
                messageList.replaceChildren()
                if (result.messages.length === 0) {
                    const emptyMessage = document.createElement('p')
                    emptyMessage.className = 'empty-messages'
                    emptyMessage.textContent = 'No messages yet. Start the conversation.'
                    messageList.appendChild(emptyMessage)
                } else {
                    result.messages.forEach((message) => appendMessage(messageList, message))
                }

                privateForm.hidden = true
                messages.hidden = false
            } catch (error) {
                feedback.textContent = error.message
                button.disabled = false
            }
        })

        const messageForm = room.querySelector('.message-form')
        messageForm?.addEventListener('submit', async (event) => {
            event.preventDefault()

            const input = messageForm.elements.message
            const feedback = messageForm.querySelector('.message-error')
            const button = messageForm.querySelector('button[type="submit"]')
            const content = input.value.trim()
            if (!content) {
                return
            }

            feedback.textContent = ''
            button.disabled = true

            const payload = {
                action: 'add_message',
                room_id: room.dataset.roomId,
                message: content
            }
            if (room.dataset.private === 'true') {
                payload.room_password = privateRoomPasswords.get(room.dataset.roomId)
            }

            try {
                const result = await postApi(payload)
                const emptyMessage = messageList.querySelector('.empty-messages')
                emptyMessage?.remove()
                appendMessage(messageList, result)
                input.value = ''
                input.focus()
            } catch (error) {
                feedback.textContent = error.message
            } finally {
                button.disabled = false
            }
        })
    })
})
