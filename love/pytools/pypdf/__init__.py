"""Shim: the host has PyPDF2 2.12.1 (last Python 3.6 line); the
converter scripts import the modern pypdf name. Re-export PyPDF2."""
from PyPDF2 import *  # noqa: F401,F403
from PyPDF2 import PdfReader  # noqa: F401
