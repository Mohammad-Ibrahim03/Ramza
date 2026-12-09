import sys

from pypdf import PdfReader


def main():
    reader = PdfReader(sys.argv[1])
    for page in reader.pages:
        sys.stdout.write(page.extract_text() or "")
        sys.stdout.write("\n")


if __name__ == "__main__":
    main()
