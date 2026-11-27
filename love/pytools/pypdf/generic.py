"""Shim for pypdf.generic — see pypdf/__init__.py."""
from PyPDF2.generic import *  # noqa: F401,F403
from PyPDF2.generic import ContentStream, TextStringObject, ByteStringObject  # noqa: F401
