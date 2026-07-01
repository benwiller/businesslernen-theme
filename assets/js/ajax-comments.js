(function () {
    'use strict';

    function getMessageBox() {
        return document.getElementById('ajax-comment-message');
    }

    function showMessage(message, isError) {
        const box = getMessageBox();

        if (!box) {
            return;
        }

        box.textContent = message;
        box.classList.remove('is-error', 'is-success');
        box.classList.add(isError ? 'is-error' : 'is-success');
    }

    function setSubmitState(form, isLoading) {
        const submit = form.querySelector('[type="submit"]');

        if (!submit) {
            return;
        }

        if (isLoading) {
            submit.dataset.originalText = submit.textContent;
            submit.textContent = bqAjaxComments.loadingText;
            submit.disabled = true;
        } else {
            submit.textContent = submit.dataset.originalText || submit.textContent;
            submit.disabled = false;
        }
    }

    function findDirectChildrenList(parentComment) {
        const children = Array.prototype.slice.call(parentComment.children);

        return children.find(function (child) {
            return child.classList && child.classList.contains('children');
        });
    }

    function insertComment(html, parentId) {
        const template = document.createElement('template');
        template.innerHTML = html.trim();

        const newComment = template.content.firstElementChild;

        if (!newComment) {
            return null;
        }

        if (parentId && Number(parentId) > 0) {
            const parentComment = document.getElementById('comment-' + parentId);

            if (!parentComment) {
                return null;
            }

            let childrenList = findDirectChildrenList(parentComment);

            if (!childrenList) {
                childrenList = document.createElement('ol');
                childrenList.className = 'children';
                parentComment.appendChild(childrenList);
            }

            childrenList.appendChild(newComment);
        } else {
            const commentsList = document.getElementById('comments-list');

            if (!commentsList) {
                return null;
            }

            commentsList.appendChild(newComment);
        }

        newComment.setAttribute('tabindex', '-1');
        newComment.focus();

        return newComment;
    }

    function clearCommentField(form) {
        const commentField = form.querySelector('[name="comment"]');

        if (commentField) {
            commentField.value = '';
        }
    }

    function resetReplyForm() {
        const cancelReply = document.getElementById('cancel-comment-reply-link');

        if (cancelReply && cancelReply.offsetParent !== null) {
            cancelReply.click();
        }
    }

    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (!form || form.id !== 'commentform') {
            return;
        }

        event.preventDefault();

        showMessage('', false);
        setSubmitState(form, true);

        const formData = new FormData(form);
        formData.append('action', 'bq_submit_comment');

        fetch(bqAjaxComments.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(function (response) {
                return response.json().then(function (json) {
                    if (!response.ok || !json.success) {
                        const message = json && json.data && json.data.message
                            ? json.data.message
                            : bqAjaxComments.errorText;

                        throw new Error(message);
                    }

                    return json;
                });
            })
            .then(function (json) {
                const data = json.data;

                if (data.html) {
                    insertComment(data.html, data.parentId);
                }

                clearCommentField(form);
                resetReplyForm();

                showMessage(data.message || bqAjaxComments.successText, false);
            })
            .catch(function (error) {
                showMessage(error.message || bqAjaxComments.errorText, true);
            })
            .finally(function () {
                setSubmitState(form, false);
            });
    });
})();