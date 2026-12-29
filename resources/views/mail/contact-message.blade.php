@use('App\Support\ContactSubjects')
New message from the website contact form.

Name    : {{ $senderName }}
Email   : {{ $senderEmail }}
Phone   : {{ $senderPhone ?: '-' }}
Subject : {{ ContactSubjects::label($subjectKey) }}

------------------------------------------------------------
{{ $body }}
------------------------------------------------------------

You can reply to this email; your reply goes straight to {{ $senderEmail }}.
